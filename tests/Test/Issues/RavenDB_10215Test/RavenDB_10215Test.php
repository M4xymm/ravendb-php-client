<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10215Test;

use DateTime;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Session\BeforeStoreEventArgs;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10215Test extends RemoteTestBase
{
    protected function customizeStore(DocumentStore &$store): void
    {
        $store->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $event) {
            $entity = $event->getEntity();
            if ($entity instanceof MyEntity) {
                $entity->description = (new DateTime())->format(DATE_ATOM);
            }
        });
    }

    public function testCanUseDocumentStoreBeforeStore(): void
    {
        $store = $this->getDocumentStore("t15_10215");
        try {
            $session = $store->openSession();
            try {
                $entity = new MyEntity();
                $entity->name = "Async session";
                $session->store($entity);
                $session->saveChanges();

                $this->assertNotNull($entity->description);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
