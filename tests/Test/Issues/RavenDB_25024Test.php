<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_25024Test extends RemoteTestBase
{
    public function testChangeMetadataShowsChanges(): void
    {
        $id = "users/1";
        $store = $this->getDocumentStore("t16_25024");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("user1");
                $session->store($user, $id);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, $id);
                $session->advanced()->getMetadataFor($user)->put("@refresh", (new DateTime("+1 day"))->format("Y-m-d\TH:i:s.u\Z"));

                $this->assertNotEmpty($session->advanced()->whatChanged());
                $this->assertTrue($session->advanced()->hasChanged($user));
                $this->assertTrue($session->advanced()->hasChanges());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
