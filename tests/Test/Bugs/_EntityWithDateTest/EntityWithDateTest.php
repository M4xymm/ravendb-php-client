<?php

namespace tests\RavenDB\Test\Bugs\_EntityWithDateTest;

use DateTime;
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
}
