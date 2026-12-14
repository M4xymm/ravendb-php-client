<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17996Test;

use Closure;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\MetadataDictionaryInterface;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17996Test extends RemoteTestBase
{
    public function testMetadataThatDidntChangeDoesntCauseSaveChanges(): void
    {
        $store = $this->getDocumentStore("t14_17996_unchanged");
        try {
            $id = $this->storeUser($store);

            $this->assertSaveChangesRequest($store, $id, function (MetadataDictionaryInterface $metadata) {
                foreach ($metadata as $value) {
                }
            }, false);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->put(DocumentsMetadata::COLLECTION, "Users"), false);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->remove(DocumentsMetadata::REFRESH), false);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->toSimpleArray(), false);
        } finally {
            $store->close();
        }
    }

    public function testMetadataThatChangedCausedSaveChanges(): void
    {
        $store = $this->getDocumentStore("t14_17996_changed");
        try {
            $id = $this->storeUser($store);

            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->remove(DocumentsMetadata::LAST_MODIFIED), false);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->put(DocumentsMetadata::LAST_MODIFIED, "Users"), false);
            $this->assertSaveChangesRequest($store, $id, function (MetadataDictionaryInterface $metadata) {
                $metadata->put(DocumentsMetadata::LAST_MODIFIED, null);
                $metadata->put(DocumentsMetadata::LAST_MODIFIED, "Users");
            }, false);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->put("@1234", "Users"), true);
            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->put("@sfddfdsf", "fgffffg"), true);
        } finally {
            $store->close();
        }
    }

    public function testMetadataClearCausedSaveChanges(): void
    {
        $store = $this->getDocumentStore("t14_17996_clear");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $session->store($user);
                $id = $user->getId();
                $session->advanced()->getMetadataFor($user)->put("test", "1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->clear(), true);

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, $id);
                $this->assertFalse($session->advanced()->getMetadataFor($user)->containsKey("test"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testMetadataClearThatDidntChangeDoesntCauseSaveChanges(): void
    {
        $store = $this->getDocumentStore("t14_17996_clear_unchanged");
        try {
            $id = $this->storeUser($store);

            $this->assertSaveChangesRequest($store, $id, fn(MetadataDictionaryInterface $metadata) => $metadata->clear(), false);
        } finally {
            $store->close();
        }
    }

    private function storeUser(DocumentStoreInterface $store): string
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $session->store($user);
            $session->saveChanges();
            return $user->getId();
        } finally {
            $session->close();
        }
    }

    private function assertSaveChangesRequest(DocumentStoreInterface $store, string $id, Closure $action, bool $expectRequest): void
    {
        $session = $store->openSession();
        try {
            $entity = $session->load(User::class, $id);
            $metadata = $session->advanced()->getMetadataFor($entity);

            $requestsBefore = $session->advanced()->getNumberOfRequests();

            $action($metadata);

            $session->saveChanges();

            $this->assertEquals($expectRequest ? $requestsBefore + 1 : $requestsBefore, $session->advanced()->getNumberOfRequests());
        } finally {
            $session->close();
        }
    }
}
