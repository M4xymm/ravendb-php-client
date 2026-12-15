<?php

namespace tests\RavenDB\Test\Bugs\Identifiers;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class LongIdTest extends RemoteTestBase
{
    public function testCanLoadEntity(): void
    {
        $store = $this->getDocumentStore('t19_long_id');
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $session->store($user);
                $id = $user->getId();
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->load(User::class, $id));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
