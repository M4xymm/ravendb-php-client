<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16985Test extends RemoteTestBase
{
    public function testCheckIfHasChangesIsTrueAfterAddingAttachment(): void
    {
        $store = $this->getDocumentStore("t8_16985");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $session->store($user);
                $session->saveChanges();

                $session->advanced()->attachments()->store($user, "my-test.txt", "my test text");
                $this->assertTrue($session->advanced()->hasChanges());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
