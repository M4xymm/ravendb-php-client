<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4241Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4241Test extends RemoteTestBase
{
    private const DOCUMENT_ID = "TestDocuments/1";

    public function testPassingDuplicateDocumentIdsToAdvancedLazilyLoadShouldNotResultInDocumentsFailingToLoad(): void
    {
        $store = $this->getDocumentStore("t15_4241");
        try {
            self::storeDocument($store);

            $session = $store->openSession();
            try {
                $session->advanced()->lazily()->load(TestDocument::class, [self::DOCUMENT_ID, self::DOCUMENT_ID]);
                $session->advanced()->eagerly()->executeAllPendingLazyOperations();

                $doc = $session->load(TestDocument::class, self::DOCUMENT_ID);
                $this->assertNotNull($doc);
                $this->assertEquals(1, $doc->value);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $docs = $session->advanced()->lazily()->load(TestDocument::class, [self::DOCUMENT_ID, self::DOCUMENT_ID])->getValue();
                $this->assertCount(1, $docs);
                $this->assertNotNull($docs[self::DOCUMENT_ID]);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $docs = $session->advanced()->lazily()->load(TestDocument::class, [self::DOCUMENT_ID, self::DOCUMENT_ID, self::DOCUMENT_ID])->getValue();
                $this->assertCount(1, $docs);
                $this->assertNotNull($docs[self::DOCUMENT_ID]);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $docs = $session->advanced()->lazily()->load(TestDocument::class, [self::DOCUMENT_ID, "items/123", self::DOCUMENT_ID])->getValue();
                $this->assertCount(2, $docs);
                $this->assertNotNull($docs[self::DOCUMENT_ID]);
                $this->assertArrayHasKey("items/123", $docs);
                $this->assertNull($docs["items/123"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testPassingDuplicateDocumentIdsToLoadWithIncludeShouldNotThrow(): void
    {
        $store = $this->getDocumentStore("t15_4241");
        try {
            self::storeDocument($store);

            $session = $store->openSession();
            try {
                $docs = $session->include("foo")->load(TestDocument::class, [self::DOCUMENT_ID, self::DOCUMENT_ID]);
                $this->assertCount(1, $docs);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $docs = $session->include("foo")->load(TestDocument::class, [self::DOCUMENT_ID, "items/123", self::DOCUMENT_ID]);
                $this->assertCount(2, $docs);
                $this->assertNotNull($docs[self::DOCUMENT_ID]);
                $this->assertArrayHasKey("items/123", $docs);
                $this->assertNull($docs["items/123"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function storeDocument(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $doc = new TestDocument();
            $doc->id = self::DOCUMENT_ID;
            $doc->value = 1;
            $session->store($doc);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
