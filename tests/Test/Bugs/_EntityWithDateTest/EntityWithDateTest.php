<?php

namespace tests\RavenDB\Test\Bugs\_EntityWithDateTest;

use DateTime;
use DateTimeZone;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use tests\RavenDB\RemoteTestBase;

class EntityWithDateTest extends RemoteTestBase
{
    public function testCanSerializeAndDeserializeEntityWithDates(): void
    {
        $store = $this->getDocumentStore('t19_entity_with_date');
        try {
            $session = $store->openSession();
            try {
                $foo = new Foo();
                $foo->setCreatedAt(new DateTime('2010-01-01'));
                $session->store($foo);
                $session->saveChanges();
                $id = $foo->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(new DateTime('2010-01-01'), $session->load(Foo::class, $id)->getCreatedAt());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testStoresDateWithFullPrecision(): void
    {
        $store = $this->getDocumentStore('dtnan_entity_with_date_precision');
        try {
            $createdAt = new DateTime('2010-01-01T10:20:30.123456Z');

            $session = $store->openSession();
            try {
                $foo = new Foo();
                $foo->setCreatedAt($createdAt);
                $session->store($foo);
                $session->saveChanges();
                $id = $foo->getId();
            } finally {
                $session->close();
            }

            $command = GetDocumentsCommand::forSingleDocument($id);
            $store->getRequestExecutor()->execute($command);
            $this->assertEquals('2010-01-01T10:20:30.1234560Z', $command->getResult()->getResults()[0]['createdAt']);

            $session = $store->openSession();
            try {
                $loaded = $session->load(Foo::class, $id);
                $this->assertEquals($createdAt, $loaded->getCreatedAt());
                $this->assertEmpty($session->advanced()->whatChanged());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testKeepsInstantOfDateInOtherTimezone(): void
    {
        $store = $this->getDocumentStore('dtfix_entity_with_date_offset');
        try {
            $createdAt = new DateTime('2010-01-01T10:20:30.123456+02:00');

            $session = $store->openSession();
            try {
                $foo = new Foo();
                $foo->setCreatedAt($createdAt);
                $session->store($foo, 'foos/1');
                $session->timeSeriesFor('foos/1', 'Heartrate')->append($createdAt, [59]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertEquals('2010-01-01T10:20:30.123456+02:00', $createdAt->format('Y-m-d\TH:i:s.uP'));

            $command = GetDocumentsCommand::forSingleDocument('foos/1');
            $store->getRequestExecutor()->execute($command);
            $this->assertEquals('2010-01-01T10:20:30.1234560+02:00', $command->getResult()->getResults()[0]['createdAt']);

            $session = $store->openSession();
            try {
                $this->assertEquals($createdAt, $session->load(Foo::class, 'foos/1')->getCreatedAt());

                $timestamp = $session->timeSeriesFor('foos/1', 'Heartrate')->get()[0]->getTimestamp();
                $this->assertEquals('2010-01-01T08:20:30.123', $timestamp->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v'));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
