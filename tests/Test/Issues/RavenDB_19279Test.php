<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Exceptions\Documents\DocumentDoesNotExistException;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19279Test extends RemoteTestBase
{
    public function testSaving_Counters_In_Wrong_Document_When_Store_Docs_And_Attachment_In_SameRequest(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("User 1");
                $user2 = new User();
                $user2->setName("User 2");
                $user3 = new User();
                $user3->setName("User 3");

                $session->store($user, "users/");
                $session->store($user2, "users/");
                $session->store($user3, "users/");

                $session->countersFor($user)->increment("HeartRate", 1);
                $session->countersFor($user2)->increment("HeartRate", 1);

                $this->expectException(DocumentDoesNotExistException::class);
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
