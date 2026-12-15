<?php

namespace tests\RavenDB\Test\Issues\UpdateGettersTest;

use tests\RavenDB\RemoteTestBase;

class UpdateGettersTest extends RemoteTestBase
{
    public function testShouldUpdateGetters(): void
    {
        $store = $this->getDocumentStore("t18_update_getters");
        try {
            (new EntityIndex())->execute($store);

            $session = $store->openSession();
            try {
                $entity = new Entity();
                $entity->setProperty("testing");
                $session->store($entity);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $result = $session->query(Entity::class, EntityIndex::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("getter", "testing")
                    ->first();
                $result->setProperty("modified");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->query(Entity::class, EntityIndex::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("getter", "modified")
                    ->toList();
                $this->assertCount(1, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
