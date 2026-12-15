<?php

namespace tests\RavenDB\Test\Bugs\_CreateIndexesRemotelyTest;

use RavenDB\Documents\Operations\Indexes\GetIndexNamesOperation;
use tests\RavenDB\RemoteTestBase;

class CreateIndexesRemotelyTest extends RemoteTestBase
{
    public function testCanDoSoDirectUrl(): void
    {
        $store = $this->getDocumentStore("t18_create_indexes_remotely");
        try {
            $store->executeIndexes([new PostsByMonthPublishedCount(), new TagsCount()]);

            $indexNames = $store->maintenance()->send(new GetIndexNamesOperation(0, 10))->getArrayCopy();
            sort($indexNames);
            $this->assertEquals(["PostsByMonthPublishedCount", "TagsCount"], $indexNames);
        } finally {
            $store->close();
        }
    }
}
