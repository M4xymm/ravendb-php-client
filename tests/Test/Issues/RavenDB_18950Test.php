<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_18950Test extends RemoteTestBase
{
    public function testCanGenerateProperIdentityServerSide(): void
    {
        $store = $this->getDocumentStore("t16_18950");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("User 1");
                $session->store($user, "users/");
                $session->saveChanges();

                $this->assertEquals("users/0000000000000000001-A", $user->getId());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->load(User::class, "users/0000000000000000001-A"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
