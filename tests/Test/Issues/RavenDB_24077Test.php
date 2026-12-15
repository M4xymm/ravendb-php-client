<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Indexes\AbstractIndexCreationTaskArray;
use RavenDB\Documents\Indexes\IndexCreation;
use RavenDB\Documents\Operations\Indexes\GetIndexNamesOperation;
use tests\RavenDB\RemoteTestBase;

class RavenDB_24077Test extends RemoteTestBase
{
    public function testCreateIndexesShouldNotThrowWhenIndexesListIsEmpty(): void
    {
        $store = $this->getDocumentStore("t18_24077");
        try {
            IndexCreation::createIndexes(new AbstractIndexCreationTaskArray(), $store);
            $store->executeIndexes([]);

            $this->assertEmpty($store->maintenance()->send(new GetIndexNamesOperation(0, 10)));
        } finally {
            $store->close();
        }
    }
}
