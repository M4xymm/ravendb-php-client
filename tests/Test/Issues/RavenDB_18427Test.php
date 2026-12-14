<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_18427Test extends RemoteTestBase
{
    public function testStoringTrackedEntityUnderDifferentIdThrows(): void
    {
        $store = $this->getDocumentStore("t16_18427");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Foo/Bar");
                $session->store($user, "foo");
                $session->store($user, "Foo");

                try {
                    $session->store($user, "bar");
                    $this->fail("Expected IllegalStateException");
                } catch (IllegalStateException) {
                }

                $session->saveChanges();

                $this->assertEquals(1, $session->query(User::class)->count());
                $this->assertNotNull($session->load(User::class, "foo"));
                $this->assertNull($session->load(User::class, "bar"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
