<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class Issue_19302Test extends RemoteTestBase
{
    public function testConditionalLoadInSameSession(): void
    {
        $store = $this->getDocumentStore("t15_19302");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("RavenDB");
                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $changeVector = $session->advanced()->getChangeVectorFor($user);
                $this->assertNotNull($user);
                $this->assertEquals("RavenDB", $user->getName());

                $user->setName("RavenDB Sync");
                $session->saveChanges();

                $conditional = $session->advanced()->conditionalLoad(User::class, "users/1", $changeVector);
                $this->assertEquals("RavenDB Sync", $conditional->getEntity()->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
