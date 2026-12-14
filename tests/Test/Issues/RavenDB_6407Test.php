<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\Batches\PatchCommandData;
use RavenDB\Documents\Operations\PatchRequest;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_6407Test extends RemoteTestBase
{
    public function testWillPreserveRemovedPropertiesAcrossSaves(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Arava Eini");
                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->defer(new PatchCommandData("users/1", null, PatchRequest::forScript(
                    "var parts = this.name.split(' '); this.FirstName = parts[0]; this.LastName = parts[1];"
                ), null));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $user->setAge($user->getAge() + 1);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $count = $session->advanced()
                    ->rawQuery(User::class, "from Users where FirstName = 'Arava'")
                    ->waitForNonStaleResults()
                    ->count();
                $this->assertEquals(1, $count);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
