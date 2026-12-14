<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3276Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_3276Test extends RemoteTestBase
{
    public function testDictionaryWithEmptyStringAsKeyShouldWorkInSession(): void
    {
        $store = $this->getDocumentStore("t16_3276");
        try {
            $session = $store->openSession();
            try {
                $entity = new TestEntity();
                $entity->setItems(["" => "value for empty string"]);
                $session->store($entity);
                $session->saveChanges();
                $id = $entity->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $entity = $session->load(TestEntity::class, $id);

                $this->assertNotNull($entity);
                $this->assertEquals(["" => "value for empty string"], $entity->getItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testDictionaryWithEmptyStringAsKeyShouldWorkInBulkInsert(): void
    {
        $store = $this->getDocumentStore("t10_3276");
        try {
            $bulkInsert = $store->bulkInsert();
            $entity = new TestEntity();
            $entity->setItems(["" => "value for empty string"]);
            $bulkInsert->store($entity);
            $id = $entity->getId();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $entity = $session->load(TestEntity::class, $id);

                $this->assertNotNull($entity);
                $this->assertEquals(["" => "value for empty string"], $entity->getItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
