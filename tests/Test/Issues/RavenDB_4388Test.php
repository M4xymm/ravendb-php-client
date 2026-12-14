<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4388Test extends RemoteTestBase
{
    public function testShouldCleanupCache(): void
    {
        $store = $this->getDocumentStore("t16_4388");
        try {
            $executor = $store->getRequestExecutor();
            $executor->execute(new PutDocumentCommand("keys/1", null, ["name" => "key"]));
            $executor->execute(GetDocumentsCommand::forSingleDocument("keys/1"));

            $cache = $executor->getCache();
            $this->assertGreaterThan(0, $cache->getNumberOfItems());

            $cache->clear();
            $this->assertEquals(0, $cache->getNumberOfItems());
        } finally {
            $store->close();
        }
    }
}
