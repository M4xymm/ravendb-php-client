<?php

namespace tests\RavenDB\Test\Bugs\_EntityWithDateTest;

use DateTime;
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
}
