<?php

namespace tests\RavenDB\Test\Issues\RavenDB_15746Test;

use RavenDB\Documents\Operations\Indexes\GetIndexOperation;
use tests\RavenDB\RemoteTestBase;

class RavenDB_15746Test extends RemoteTestBase
{
    public function testCanGetThrottlingValueFromIndexDefinition(): void
    {
        $store = $this->getDocumentStore("t18_15746");
        try {
            $index = new Orders_ByOrderedAtAndShippedAt();
            $index->getConfiguration()["Indexing.Throttling.TimeIntervalInMs"] = "5000";
            $index->execute($store);

            $definition = $store->maintenance()->send(new GetIndexOperation($index->getIndexName()));

            $this->assertEquals("5000", $definition->getConfiguration()["Indexing.Throttling.TimeIntervalInMs"]);
        } finally {
            $store->close();
        }
    }
}
