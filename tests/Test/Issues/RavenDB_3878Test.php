<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3878Test extends RemoteTestBase
{
    public function testCanHandle304InMultiGet(): void
    {
        $store = $this->getDocumentStore("t16_3878");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("user1");
                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(User::class, "users/1");
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->advanced()->lazily()->load(User::class, "users/1")->getValue();
                $this->assertNotNull($user);
                $this->assertEquals("user1", $user->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
