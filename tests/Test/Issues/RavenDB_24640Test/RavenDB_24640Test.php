<?php

namespace tests\RavenDB\Test\Issues\RavenDB_24640Test;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionOpeningStrategy;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use tests\RavenDB\RemoteTestBase;

class RavenDB_24640Test extends RemoteTestBase
{
    private const DOCUMENT_ID = "TestDocuments-1-A";

    protected function customizeStore(DocumentStore &$store): void
    {
        $conventions = $store->getConventions();
        $conventions->setPreserveDocumentPropertiesNotFoundOnModel(true);
        $conventions->setIdentityPartsSeparator("-");
        $conventions->setMaxNumberOfRequestsPerSession(PHP_INT_MAX);
        $conventions->setUseOptimisticConcurrency(true);
    }

    public function testShouldWork(): void
    {
        $store = $this->getDocumentStore("t5_24640");
        try {
            $testDocument = new TestDocument();
            $testDocument->setId(self::DOCUMENT_ID);
            $testDocument->setName("Foo");

            $session = $store->openSession();
            try {
                $session->store($testDocument);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setName("Test");
            $store->subscriptions()->create(TestDocument::class, $options, $store->getDatabase());

            $workerOptions = new SubscriptionWorkerOptions("Test");
            $workerOptions->setStrategy(SubscriptionOpeningStrategy::takeOver());
            $worker = $store->subscriptions()->getSubscriptionWorker($workerOptions, TestDocument::class, $store->getDatabase());

            $names = [];
            $worker->addAfterAcknowledgmentListener(function (SubscriptionBatch $batch) use ($worker, &$names) {
                foreach ($batch->getItems() as $item) {
                    $names[$item->getResult()->getName()] = true;
                }
                if (count($names) >= 2) {
                    $worker->close();
                }
            });

            $batches = 0;
            $worker->run(function (SubscriptionBatch $batch) use ($store, &$batches) {
                $session = $batch->openSession();
                try {
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                if ($batches++ === 0) {
                    $store->getRequestExecutor()->execute(new PutDocumentCommand(self::DOCUMENT_ID, null, [
                        "Id" => self::DOCUMENT_ID,
                        "name" => "Documents",
                        "Foo" => "EGOR",
                        "@metadata" => ["@collection" => "TestDocuments"],
                    ]));
                }
            });

            $this->assertEquals(["Foo", "Documents"], array_keys($names));

            $command = GetDocumentsCommand::forSingleDocument(self::DOCUMENT_ID);
            $store->getRequestExecutor()->execute($command);
            $document = $command->getResult()->getResults()[0];

            $this->assertEquals("Documents", $document["name"]);
            $this->assertEquals("EGOR", $document["Foo"]);
        } finally {
            $store->close();
        }
    }
}
