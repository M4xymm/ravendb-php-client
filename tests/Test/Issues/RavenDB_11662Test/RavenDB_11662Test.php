<?php

namespace tests\RavenDB\Test\Issues\RavenDB_11662Test;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\DeleteByQueryOperation;
use RavenDB\Documents\Operations\OperationStatusFetchMode;
use RavenDB\Documents\Queries\IndexQuery;
use RavenDB\Documents\Queries\QueryOperationOptions;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11662Test extends RemoteTestBase
{
    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setOperationStatusFetchMode(OperationStatusFetchMode::Polling);
    }

    public function testCanUsePollingForFetchingOperationStatus(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $index = new Company_ByName();
            $index->execute($store);

            $session = $store->openSession();
            try {
                for ($i = 0; $i < 1500; $i++) {
                    $company = new Company();
                    $company->setName("Company " . $i);
                    $session->store($company);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $options = new QueryOperationOptions();
            $options->setMaxOpsPerSecond(500);

            $operation = $store->operations()->sendAsync(
                new DeleteByQueryOperation(new IndexQuery("FROM INDEX '" . $index->getIndexName() . "'"), $options));

            $this->assertEquals(OperationStatusFetchMode::Polling, $operation->getStatusFetchMode());

            $progresses = [];
            $operation->addOnProgressChangedListener(function ($sender, $progress) use (&$progresses) {
                $progresses[] = $progress;
            });

            $operation->waitForCompletion(Duration::ofSeconds(30));

            $this->assertNotEmpty($progresses);
        } finally {
            $store->close();
        }
    }
}
