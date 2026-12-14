<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10737Test;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Primitives\NetISO8601Utils;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10737Test extends RemoteTestBase
{
    public function testInsertWithExpirations(): void
    {
        $store = $this->getDocumentStore("t14_10737_insert");
        try {
            $session = $store->openSession();
            try {
                $expirationDate = new DateTime("+2 days", new DateTimeZone("UTC"));

                $item = new SampleItem();
                $session->store($item);
                $session->advanced()->getMetadataFor($item)->put(DocumentsMetadata::EXPIRES, $expirationDate);
                $session->saveChanges();

                $this->assertEquals(
                    NetISO8601Utils::format($expirationDate),
                    $session->advanced()->getMetadataFor($item)->get(DocumentsMetadata::EXPIRES)
                );
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testInsertThenLoadAndUpdateWithExpirations(): void
    {
        $expirationDate = new DateTime("+2 days", new DateTimeZone("UTC"));
        $this->assertLoadAndUpdateWithExpiration("t14_10737_update", $expirationDate, NetISO8601Utils::format($expirationDate));
    }

    public function testInsertThenLoadAndUpdateWithExpirationsWithOffset(): void
    {
        $expirationDate = new DateTimeImmutable("+2 days", new DateTimeZone("+02:00"));
        $this->assertLoadAndUpdateWithExpiration("t14_10737_update_offset", $expirationDate, $expirationDate->format("Y-m-d\\TH:i:s.v0000P"));
    }

    private function assertLoadAndUpdateWithExpiration(string $database, DateTimeInterface $expirationDate, string $expected): void
    {
        $store = $this->getDocumentStore($database);
        try {
            $session = $store->openSession();
            try {
                $item = new SampleItem();
                $session->store($item);
                $session->saveChanges();
                $id = $item->id;
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = $session->load(SampleItem::class, $id);
                $session->advanced()->getMetadataFor($item)->put(DocumentsMetadata::EXPIRES, $expirationDate);
                $session->saveChanges();

                $this->assertEquals($expected, $session->advanced()->getMetadataFor($item)->get(DocumentsMetadata::EXPIRES));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
