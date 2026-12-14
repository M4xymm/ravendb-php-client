<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3491Test extends RemoteTestBase
{
    private static function storeUsersAndGetSecondUserChangeVector(DocumentStore $store): string
    {
        $session = $store->openSession();
        try {
            $users = [];
            foreach ([["john", 22], ["KY", 30], ["BEN", 30], ["Hila", 29], ["Revital", 34]] as $i => [$name, $age]) {
                $user = new User();
                $user->setId("users/" . ($i + 1));
                $user->setName($name);
                $user->setAge($age);
                $session->store($user);
                $users[] = $user;
            }
            $session->saveChanges();

            return $session->advanced()->getChangeVectorFor($users[1]);
        } finally {
            $session->close();
        }
    }

    private function runUntilNoDocsLeft(DocumentStore $store, string $name, ?string $className, callable $collect): void
    {
        $options = new SubscriptionWorkerOptions($name);
        $options->setCloseWhenNoDocsLeft(true);
        $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
        $options->setMaxErroneousPeriod(Duration::ofSeconds(5));
        $worker = $store->subscriptions()->getSubscriptionWorker($options, $className);

        try {
            $worker->run(function (SubscriptionBatch $batch) use ($collect) {
                foreach ($batch->getItems() as $item) {
                    $collect($item);
                }
            });
            $this->fail("Expected the subscription to be closed when no documents are left");
        } catch (SubscriptionClosedException $e) {
            $this->assertTrue($e->isNoDocsLeft());
        }
    }

    public function testSubscriptionWithEtag(): void
    {
        $store = $this->getDocumentStore("t4_3491");
        try {
            $changeVector = self::storeUsersAndGetSecondUserChangeVector($store);

            $creationOptions = new SubscriptionCreationOptions();
            $creationOptions->setQuery("from Users");
            $creationOptions->setChangeVector($changeVector);
            $name = $store->subscriptions()->create($creationOptions);

            $keys = [];
            $ages = [];
            $this->runUntilNoDocsLeft($store, $name, null, function ($item) use (&$keys, &$ages) {
                $keys[] = $item->getId();
                $ages[] = $item->getResult()['age'];
            });

            $this->assertEquals(["users/3", "users/4", "users/5"], $keys);
            $this->assertEquals([30, 29, 34], $ages);
        } finally {
            $store->close();
        }
    }

    public function testStronglyTypedSubscriptionWithStartEtag(): void
    {
        $store = $this->getDocumentStore("t4_3491");
        try {
            $changeVector = self::storeUsersAndGetSecondUserChangeVector($store);

            $creationOptions = new SubscriptionCreationOptions();
            $creationOptions->setChangeVector($changeVector);
            $name = $store->subscriptions()->create(User::class, $creationOptions);

            $keys = [];
            $ages = [];
            $this->runUntilNoDocsLeft($store, $name, User::class, function ($item) use (&$keys, &$ages) {
                /** @var User $user */
                $user = $item->getResult();
                $keys[] = $user->getId();
                $ages[] = $user->getAge();
            });

            $this->assertEquals(["users/3", "users/4", "users/5"], $keys);
            $this->assertEquals([30, 29, 34], $ages);
        } finally {
            $store->close();
        }
    }
}
