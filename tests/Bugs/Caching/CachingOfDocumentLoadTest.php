<?php

namespace tests\RavenDB\Bugs\Caching;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class CachingOfDocumentLoadTest extends RemoteTestBase
{
    public function test_can_cache_document_load(): void
    {
        $store = $this->getDocumentStore('CachingOfDocumentLoadTest_' . bin2hex(random_bytes(4)));
        try {
            $this->storeAndLoadUser($store);

            $session = $store->openSession();
            try {
                $session->load(User::class, "users/1-A");
                $this->assertEquals(1, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function test_after_modification_will_get_value_from_server(): void
    {
        $store = $this->getDocumentStore('CachingOfDocumentLoadTest_' . bin2hex(random_bytes(4)));
        try {
            $this->storeAndLoadUser($store);

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1-A");
                $user->setName("Rahien");
                $this->assertEquals(1, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1-A");
                $this->assertEquals("Rahien", $user->getName());
                $this->assertEquals(1, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeAndLoadUser(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->setName("Ayende");
            $session->store($user);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $session = $store->openSession();
        try {
            $session->load(User::class, "users/1-A");
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
