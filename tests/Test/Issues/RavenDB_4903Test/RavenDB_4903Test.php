<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4903Test;

use RavenDB\Documents\Session\IndexesWaitOptsBuilder;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4903Test extends RemoteTestBase
{
    public function testCanAutomaticallyWaitForIndexes(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $this->assertEmpty($session->query(User::class)->whereEquals("name", "Oren")->toList());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->waitForIndexesAfterSaveChanges(
                    fn(IndexesWaitOptsBuilder $builder) => $builder->withTimeout(Duration::ofSeconds(30))
                );

                $user = new User();
                $user->setName("Oren");
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotEmpty($session->query(User::class)->whereEquals("name", "Oren")->toList());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
