<?php

namespace tests\RavenDB\Test\Bugs\Metadata;

use DateTimeImmutable;
use DateTimeZone;
use RavenDB\Constants\DocumentsMetadata;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class LastModifiedLocalTest extends RemoteTestBase
{
    public function testCanAccessLastModifiedAsMetadata(): void
    {
        $store = $this->getDocumentStore('t19_last_modified_local');
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $session->store($user);
                $before = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                $session->saveChanges();
                $after = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                $id = $user->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, $id);
                $lastModified = $session->advanced()->getMetadataFor($user)->get(DocumentsMetadata::LAST_MODIFIED);
                $this->assertNotNull($lastModified);

                $lastModified = new DateTimeImmutable($lastModified);
                $this->assertGreaterThanOrEqual($before, $lastModified);
                $this->assertLessThanOrEqual($after, $lastModified);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
