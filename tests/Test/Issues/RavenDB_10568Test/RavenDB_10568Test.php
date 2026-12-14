<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10568Test;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\BeforeStoreEventArgs;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10568Test extends RemoteTestBase
{
    public function testMetadataChangesAreAvailableForWhatChanged(): void
    {
        $store = $this->getDocumentStore("t14_10568_what_changed");
        try {
            $this->storeDocumentWithMetadataValue($store);

            $session = $store->openSession();
            try {
                $doc = $session->load(Document::class, "my-id/123");
                $session->advanced()->getMetadataFor($doc)->put("Value", "b");

                $changes = $session->advanced()->whatChanged()["my-id/123"]->getArrayCopy();
                $lastChange = end($changes);

                $this->assertTrue($lastChange->getChange()->isFieldChanged());
                $this->assertEquals("Value", $lastChange->getFieldName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testMetadataIsAvailableOnBeforeStoreEvent(): void
    {
        $store = $this->getDocumentStore("t14_10568_before_store");
        try {
            $this->storeDocumentWithMetadataValue($store);

            $session = $store->openSession();
            try {
                $doc = $session->load(Document::class, "my-id/123");
                $this->assertEquals("a", $session->advanced()->getMetadataFor($doc)->get("Value"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testMetadataOnNewDocumentIsAvailableOnBeforeStore(): void
    {
        $store = $this->getDocumentStore("t14_10568_new_document");
        try {
            $session = $store->openSession();
            try {
                $url = null;
                $session->advanced()->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $args) use (&$url) {
                    $url = $args->getDocumentMetadata()->get("Url");
                });

                $document = Document::withId("my-id/123");
                $session->store($document);
                $session->advanced()->getMetadataFor($document)->put("Url", "/my-url");

                $session->saveChanges();

                $this->assertEquals("/my-url", $url);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeDocumentWithMetadataValue(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $session->advanced()->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $args) {
                $args->getDocumentMetadata()->put("Value", "a");
            });
            $session->store(Document::withId("my-id/123"));
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
