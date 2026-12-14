<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_2233Test extends RemoteTestBase
{
    public function testCanMultipleQuery(): void
    {
        $store = $this->getDocumentStore("t16_2233");
        try {
            $session = $store->openSession();
            try {
                foreach (["users/1", "users/2", "users/3"] as $id) {
                    $user = new User();
                    $user->setName("user1");
                    $session->store($user, $id);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->load(User::class, ["users/3", "users/2", "users/1", "users/999", "users/2"]);

                $this->assertCount(4, $results);
                foreach (["users/3", "users/2", "users/1"] as $id) {
                    $this->assertEquals($id, $session->advanced()->getMetadataFor($results[$id])->get("@id"));
                }
                $this->assertNull($results["users/999"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
