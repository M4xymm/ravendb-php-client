<?php

namespace tests\RavenDB\Test\MailingList\_MichaTest;

use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\Documents\Operations\Indexes\DeleteIndexOperation;
use RavenDB\Documents\Operations\Indexes\GetIndexOperation;
use RavenDB\Documents\Operations\PatchByQueryOperation;
use RavenDB\Documents\Queries\IndexQuery;
use tests\RavenDB\RemoteTestBase;

class MichaTest extends RemoteTestBase
{
    public function testCanDeleteIndex(): void
    {
        $store = $this->getDocumentStore("t18_micha");
        try {
            (new EntityEntityIdPatch())->execute($store);
            $this->waitForIndexing($store);

            $store->operations()->send(new PatchByQueryOperation(new IndexQuery(
                "FROM INDEX 'EntityEntityIdPatch' UPDATE { this.entityTypeId = this.entityType; delete this.entityType }"
            )));

            $name = $store->maintenance()->send(new GetIndexOperation("EntityEntityIdPatch"))->getName();
            $store->maintenance()->send(new DeleteIndexOperation("EntityEntityIdPatch"));

            $indexNames = array_map(fn($index) => $index->getName(), $store->maintenance()->send(new GetStatisticsOperation())->getIndexes()->getArrayCopy());
            $this->assertNotContains($name, $indexNames);
        } finally {
            $store->close();
        }
    }
}
