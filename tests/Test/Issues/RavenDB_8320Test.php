<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\QueryCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Queries\IndexQuery;
use RavenDB\Documents\Queries\QueryResult;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8320Test extends RemoteTestBase
{
    public function testDisableCachingShouldWork(): void
    {
        $store = $this->getDocumentStore("t17b_8320");
        try {
            $cache = $store->getRequestExecutor()->getCache();
            $query = new IndexQuery("FROM Users");

            $result = $this->executeQuery($store, $query);
            $this->assertGreaterThanOrEqual(0, $result->getDurationInMs());
            $this->assertEquals(1, $cache->getNumberOfItems());

            $result = $this->executeQuery($store, $query);
            $this->assertEquals(-1, $result->getDurationInMs());

            $query->setDisableCaching(true);
            $result = $this->executeQuery($store, $query);
            $this->assertGreaterThanOrEqual(0, $result->getDurationInMs());

            $cache->clear();
            $this->assertEquals(0, $cache->getNumberOfItems());

            $result = $this->executeQuery($store, $query);
            $this->assertGreaterThanOrEqual(0, $result->getDurationInMs());
            $this->assertEquals(0, $cache->getNumberOfItems());
        } finally {
            $store->close();
        }
    }

    private function executeQuery(DocumentStoreInterface $store, IndexQuery $query): QueryResult
    {
        $session = $store->openSession();
        try {
            $command = new QueryCommand($session, $query, false, false);
            $store->getRequestExecutor()->execute($command);
            return $command->getResult();
        } finally {
            $session->close();
        }
    }
}
