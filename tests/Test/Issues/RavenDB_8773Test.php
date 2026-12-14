<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8773Test extends RemoteTestBase
{
    public function testCanDealWithDocumentsAndAttachmentsHavingHashCharacter(): void
    {
        $store = $this->getDocumentStore("t8_8773");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("#");
                $session->store($user, "#");
                $session->saveChanges();

                $this->assertNotNull($session->load(User::class, "#"));

                $users = $session->query(User::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("name", "#")
                    ->toList();
                $this->assertEquals("#", $users[0]->getId());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->attachments()->store("#", "#", chr(1));
                $session->saveChanges();

                $this->assertEquals(1, $session->advanced()->attachments()->get("#", "#")->getDetails()->getSize());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->attachments()->delete("#", "#");
                $session->saveChanges();

                $this->assertNull($session->advanced()->attachments()->get("#", "#"));

                $session->delete("#");
                $this->assertNull($session->load(User::class, "#"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
