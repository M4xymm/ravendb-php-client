<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\BulkInsert\BulkInsertOperation;
use RavenDB\Documents\Session\BulkInsertOnProgressEventArgs;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_18643Test extends RemoteTestBase
{
    public function testCanGetProgressOfBulkInsert(): void
    {
        $store = $this->getDocumentStore();
        try {
            $lastInsertedDocIds = [];

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->addOnProgressListener(
                function (BulkInsertOperation $sender, BulkInsertOnProgressEventArgs $args) use (&$lastInsertedDocIds) {
                    $lastInsertedDocIds[] = $args->getProgress()->getLastProcessedId();
                }
            );

            for ($i = 1; $i <= 3; $i++) {
                $user = new User();
                $user->setName("ExampleItem/" . $i);
                $bulkInsert->store($user, "users/" . $i);
            }
            $bulkInsert->close();

            $this->assertNotEmpty($lastInsertedDocIds);
            foreach ($lastInsertedDocIds as $id) {
                $this->assertNotEmpty($id);
            }
            $this->assertEquals("users/3", end($lastInsertedDocIds));
        } finally {
            $store->close();
        }
    }
}
