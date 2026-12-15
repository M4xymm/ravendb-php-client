<?php

namespace tests\RavenDB\Test\Issues\_RavenDB1247Test;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class RavenDB1247Test extends RemoteTestBase
{
    public function testDocumentWithIdPropertyIsStoredHashSymbolInIdHashSymbolNotRemovedFromId(): void
    {
        $documentId = 'FooDocument/#123';

        $store = $this->getDocumentStore('t19_hash_symbol_in_id');
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand($documentId, null, [
                'property1' => 'ABC',
                'property2' => 123456,
                DocumentsMetadata::KEY => [DocumentsMetadata::COLLECTION => 'FooDocumentWithIdProperty'],
            ]));

            $session = $store->openSession();
            try {
                $fetched = $session->load(FooDocumentWithIdProperty::class, $documentId);
                $this->assertNotNull($fetched);
                $this->assertEquals($documentId, $fetched->getId());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testDocumentWithoutIdPropertyIsStoredHashSymbolInIdHashSymbolNotRemovedFromId(): void
    {
        $documentId = 'FooDocument/#123';
        $store = $this->getDocumentStore('t18_hash_symbol_in_id_without_id_property');
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand($documentId, null, [
                'property1' => 'ABC',
                'property2' => 123456,
                DocumentsMetadata::KEY => [DocumentsMetadata::COLLECTION => 'FooDocumentWithoutIdProperties'],
            ]));

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $fetched = $session->query(FooDocumentWithoutIdProperty::class)->firstOrDefault();
                $this->assertNotNull($fetched);
                $this->assertEquals($documentId, $session->advanced()->getDocumentId($fetched));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
