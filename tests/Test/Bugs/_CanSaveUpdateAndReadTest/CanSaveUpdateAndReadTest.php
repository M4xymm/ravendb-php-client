<?php

namespace tests\RavenDB\Test\Bugs\_CanSaveUpdateAndReadTest;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class CanSaveUpdateAndReadTest extends RemoteTestBase
{
    public function testCanReadEntityNameAfterUpdate(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $this->storeHappyEventAndMakeItSad($store);

            $session = $store->openSession();
            try {
                $event = $session->load(Event::class, "events/1-A");
                $entityName = $session->advanced()->getMetadataFor($event)->get(DocumentsMetadata::COLLECTION);
                $this->assertEquals("Events", $entityName);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanReadEntityNameAfterUpdateFromQuery(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $this->storeHappyEventAndMakeItSad($store);

            $this->assertEventsQueryIsNotEmpty($store);
        } finally {
            $store->close();
        }
    }

    public function testCanReadEntityNameAfterUpdateFromQueryAfterEntityIsInCache(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $event = new Event();
                $event->setHappy(true);
                $session->store($event);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(Event::class, "events/1-A");
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(Event::class, "events/1-A")->setHappy(false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertEventsQueryIsNotEmpty($store);
        } finally {
            $store->close();
        }
    }

    private function storeHappyEventAndMakeItSad(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $event = new Event();
            $event->setHappy(true);
            $session->store($event);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $session = $store->openSession();
        try {
            $session->load(Event::class, "events/1-A")->setHappy(false);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function assertEventsQueryIsNotEmpty(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $events = $session->query(Event::class)->waitForNonStaleResults()->toList();
            $this->assertNotEmpty($events);
        } finally {
            $session->close();
        }
    }
}
