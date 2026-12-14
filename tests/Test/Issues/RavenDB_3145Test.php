<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\DeleteDocumentCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Exceptions\ConcurrencyException;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3145Test extends RemoteTestBase
{
    public function testDeleteWithOutdatedChangeVectorThrowsConcurrencyException(): void
    {
        $store = $this->getDocumentStore("t16_3145");
        try {
            $executor = $store->getRequestExecutor();

            $put1 = new PutDocumentCommand("key/1", null, ["name" => "key"]);
            $executor->execute($put1);
            $executor->execute(new PutDocumentCommand("key/1", null, ["name" => "key"]));

            try {
                $executor->execute(new DeleteDocumentCommand("key/1", $put1->getResult()->getChangeVector()));
                $this->fail("Expected ConcurrencyException");
            } catch (ConcurrencyException $e) {
                $this->assertStringContainsString("Optimistic concurrency violation, transaction will be aborted.", $e->getMessage());
            }
        } finally {
            $store->close();
        }
    }
}
