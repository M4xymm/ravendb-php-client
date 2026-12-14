<?php

namespace tests\RavenDB\Test\Client\OptimisticConcurrencyTest;

use PHPUnit\Framework\Attributes\DataProvider;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Exceptions\ConcurrencyException;
use tests\RavenDB\RemoteTestBase;

class OptimisticConcurrencyTest extends RemoteTestBase
{
    private const string FOO_ID = "Foos/1";

    private static function storeFoo(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $session->store(new Foo("One"), self::FOO_ID);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function assertSaveChangesThrowsConcurrencyException(DocumentSessionInterface $session): void
    {
        try {
            $session->saveChanges();
        } catch (ConcurrencyException $e) {
            $this->assertStringStartsWith("Document " . self::FOO_ID . " has change vector A:1-", $e->getMessage());
            return;
        }
        $this->fail("Expected ConcurrencyException");
    }

    public function testStoreShouldThrowExceptionIfDocExistsAndOptimisticConcurrencyIsEnabled(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeFoo($store);

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);
                $session->store(new Foo("Two"), self::FOO_ID);

                $this->assertSaveChangesThrowsConcurrencyException($session);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public static function invalidChangeVectors(): array
    {
        return [
            "empty" => [""],
            "dummy" => ["A:1-dummyDbId"],
        ];
    }

    #[DataProvider("invalidChangeVectors")]
    public function testStoreShouldThrowExceptionIfDocExistsAndOptimisticConcurrencyIsEnabledWithInvalidChangeVector(string $changeVector): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeFoo($store);

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);
                $session->store(new Foo("Two"), self::FOO_ID, $changeVector);

                $this->assertSaveChangesThrowsConcurrencyException($session);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testDeleteShouldThrowExceptionIfDocExistsAndOptimisticConcurrencyIsEnabled(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeFoo($store);

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);
                $session->delete(self::FOO_ID, "A:1-dummy");

                $this->assertSaveChangesThrowsConcurrencyException($session);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
