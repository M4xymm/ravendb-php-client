<?php

namespace tests\RavenDB\Test\Issues\RavenDB_13906Test;

use RavenDB\Documents\Operations\PatchByQueryOperation;
use RavenDB\Type\Duration;
use tests\RavenDB\RemoteTestBase;

class RavenDB_13906Test extends RemoteTestBase
{
    public function testOnAfterSaveChangesOnPatchShouldWork(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $entity = new User();
                $entity->setName("Egor");
                $entity->setStatus(Status::Bad);
                $session->store($entity);
                $session->saveChanges();
                $id = $session->advanced()->getDocumentId($entity);
            } finally {
                $session->close();
            }

            $condition = false;
            $session = $store->openSession();
            try {
                $session->advanced()->addAfterSaveChangesListener(function () use (&$condition) {
                    $condition = true;
                });
                $user = $session->load(User::class, $id);
                $session->advanced()->patch($user, "status", Status::Good);
                $session->saveChanges();

                $this->assertTrue($condition);
                $this->assertEquals(Status::Good, $session->load(User::class, $id)->getStatus());
            } finally {
                $session->close();
            }

            $condition = false;
            $session = $store->openSession();
            try {
                $session->advanced()->addAfterSaveChangesListener(function () use (&$condition) {
                    $condition = true;
                });
                $store->operations()
                    ->sendAsync(new PatchByQueryOperation("from Users update { this.name = this.name + '_J'; }"))
                    ->waitForCompletion(Duration::ofMinutes(5));
                $session->saveChanges();

                $this->assertFalse($condition);
                $this->assertEquals("Egor_J", $session->load(User::class, $id)->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
