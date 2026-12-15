<?php

namespace tests\RavenDB\Test\Bugs\_CreatingIndexesTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTaskArray;
use RavenDB\Documents\Indexes\IndexCreation;
use RavenDB\Documents\Operations\Indexes\GetIndexNamesOperation;
use tests\RavenDB\RemoteTestBase;

class CreatingIndexesTest extends RemoteTestBase
{
    public function testCanCreateIndexes(): void
    {
        $store = $this->getDocumentStore("t18_creating_indexes");
        try {
            IndexCreation::createIndexes(AbstractIndexCreationTaskArray::fromArray([new AllDocs1(), new AllDocs2()]), $store);

            $indexNames = $store->maintenance()->send(new GetIndexNamesOperation(0, 10))->getArrayCopy();
            sort($indexNames);
            $this->assertEquals(["AllDocs1", "AllDocs2"], $indexNames);
        } finally {
            $store->close();
        }
    }
}
