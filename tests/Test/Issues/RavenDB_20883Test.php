<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Session\BeforeStoreEventArgs;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_20883Test extends RemoteTestBase
{
    public function testNumber_Of_Attachments_Needs_To_Match(): void
    {
        $store = $this->getDocumentStore("t8_20883");
        try {
            $store->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $e) {
                if ($e->getEntity() instanceof User) {
                    $e->getDocumentMetadata()->put(DocumentsMetadata::COLLECTION, "Users");
                    $e->getDocumentMetadata()->put("Prop", uniqid());
                }
            });

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Test");
                $session->store($user, "users/1");
                $session->advanced()->attachments()->store($user, "attachment-1", implode(array_map("chr", [1, 2, 3])));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $this->assertAttachmentsInMetadata($session, $user);

                $user->setName("Test 2");
                $session->saveChanges();
                $this->assertAttachmentsInMetadata($session, $user);

                $session->advanced()->clear();
                $user = $session->load(User::class, "users/1");
                $this->assertAttachmentsInMetadata($session, $user);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testNumber_Of_TimeSeries_Needs_To_Match_Async(): void
    {
        $store = $this->getDocumentStore("ts_c_20883");
        try {
            $store->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $e) {
                if ($e->getEntity() instanceof User) {
                    $e->getDocumentMetadata()->put(DocumentsMetadata::COLLECTION, "Users");
                    $e->getDocumentMetadata()->put("Prop", uniqid());
                }
            });

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Test");
                $session->store($user, "users/1");
                $session->timeSeriesFor($user, "timeseries-1")->append(new DateTime(), 1);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $this->assertTimeSeriesInMetadata($session, $user);

                $user->setName("Test 2");
                $session->saveChanges();
                $this->assertTimeSeriesInMetadata($session, $user);

                $session->advanced()->clear();
                $user = $session->load(User::class, "users/1");
                $this->assertTimeSeriesInMetadata($session, $user);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function assertTimeSeriesInMetadata(DocumentSessionInterface $session, User $user): void
    {
        $metadata = $session->advanced()->getMetadataFor($user);
        $this->assertTrue($metadata->containsKey(DocumentsMetadata::TIME_SERIES));
        $this->assertStringContainsString("HasTimeSeries", $metadata->getString(DocumentsMetadata::FLAGS));
        $this->assertFalse($metadata->isDirty());
    }

    private function assertAttachmentsInMetadata(DocumentSessionInterface $session, User $user): void
    {
        $metadata = $session->advanced()->getMetadataFor($user);
        $this->assertTrue($metadata->containsKey(DocumentsMetadata::ATTACHMENTS));
        $this->assertStringContainsString("HasAttachments", $metadata->getString(DocumentsMetadata::FLAGS));
        $this->assertFalse($metadata->isDirty());
        $this->assertCount(1, $session->advanced()->attachments()->getNames($user));
    }

    public function testNumber_Of_Counters_Needs_To_Match(): void
    {
        $store = $this->getDocumentStore("t10_20883_counters");
        try {
            $store->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $e) {
                if ($e->getEntity() instanceof User) {
                    $e->getDocumentMetadata()->put(DocumentsMetadata::COLLECTION, "Users");
                    $e->getDocumentMetadata()->put("Prop", uniqid());
                }
            });

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Test");
                $session->store($user, "users/1");
                $session->countersFor($user)->increment("counter-1", 3);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $this->assertCountersInMetadata($session, $user);

                $user->setName("Test 2");
                $session->saveChanges();
                $this->assertCountersInMetadata($session, $user);

                $session->advanced()->clear();
                $user = $session->load(User::class, "users/1");
                $this->assertCountersInMetadata($session, $user);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function assertCountersInMetadata(DocumentSessionInterface $session, User $user): void
    {
        $metadata = $session->advanced()->getMetadataFor($user);
        $this->assertTrue($metadata->containsKey(DocumentsMetadata::COUNTERS));
        $this->assertStringContainsString("HasCounters", $metadata->getString(DocumentsMetadata::FLAGS));
        $this->assertFalse($metadata->isDirty());
    }
}
