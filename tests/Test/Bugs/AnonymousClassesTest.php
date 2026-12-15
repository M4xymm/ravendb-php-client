<?php

namespace tests\RavenDB\Test\Bugs;

use RavenDB\Constants\DocumentsMetadata;
use tests\RavenDB\RemoteTestBase;

class AnonymousClassesTest extends RemoteTestBase
{
    public function testWillNotCreateNastyIds(): void
    {
        $store = $this->getDocumentStore('anon_nasty_ids');
        try {
            $session = $store->openSession();
            try {
                $entity = new class {
                    public int $a = 1;
                };
                $session->store($entity);
                $session->saveChanges();

                $id = $session->advanced()->getDocumentId($entity);

                $this->assertNotNull($id);
                $this->assertStringNotContainsString('.php', $id);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWillNotSetCollection(): void
    {
        $store = $this->getDocumentStore('anon_collection');
        try {
            $session = $store->openSession();
            try {
                $entity = new class {
                    public int $a = 1;
                };
                $session->store($entity);

                $metadata = $session->advanced()->getMetadataFor($entity);
                $this->assertFalse($metadata->containsKey(DocumentsMetadata::COLLECTION));

                $session->saveChanges();

                $metadata = $session->advanced()->getMetadataFor($entity);
                $this->assertEquals('@empty', $metadata->getString(DocumentsMetadata::COLLECTION));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWillNotSetPhpType(): void
    {
        $store = $this->getDocumentStore('anon2_php_type');
        try {
            $session = $store->openSession();
            try {
                $entity = new class {
                    public int $a = 1;
                };
                $session->store($entity);
                $session->saveChanges();

                $id = $session->advanced()->getDocumentId($entity);
                $session->advanced()->clear();

                $loaded = $session->load(\stdClass::class, $id);
                $metadata = $session->advanced()->getMetadataFor($loaded);
                $this->assertFalse($metadata->containsKey(DocumentsMetadata::RAVEN_PHP_TYPE));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
