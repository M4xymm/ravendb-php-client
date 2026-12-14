<?php

namespace tests\RavenDB\Test\Client\Subscriptions;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionOpeningStrategy;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriberErrorException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionDoesNotExistException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionInUseException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;
use TypeError;

class SubscriptionOperationsSignalingTest extends RemoteTestBase
{
    private static function workerOptions(string $subscriptionName): SubscriptionWorkerOptions
    {
        $options = new SubscriptionWorkerOptions($subscriptionName);
        $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
        $options->setMaxErroneousPeriod(Duration::ofSeconds(5));
        return $options;
    }

    private static function storeUser(DocumentStore $store): void
    {
        $session = $store->openSession();
        try {
            $session->store(new User());
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    public function testCanNameAndOpenWithNameOnly(): void
    {
        $store = $this->getDocumentStore("t4_signaling");
        try {
            $creationOptions = new SubscriptionCreationOptions();
            $creationOptions->setName("get-users");
            $store->subscriptions()->create(User::class, $creationOptions);

            $worker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions("get-users"), User::class);

            self::storeUser($store);

            $users = [];
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$users) {
                foreach ($batch->getItems() as $item) {
                    $users[] = $item->getResult();
                }
                $worker->close();
            });

            $this->assertCount(1, $users);
            $this->assertInstanceOf(User::class, $users[0]);
        } finally {
            $store->close();
        }
    }

    public function testWaitOnSubscriptionTaskWhenSubscriptionIsOvertaken(): void
    {
        $store = $this->getDocumentStore("t4_signaling");
        try {
            $name = $store->subscriptions()->create(User::class);
            $worker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions($name), User::class);

            self::storeUser($store);

            $concurrentWorkerEstablished = false;
            $worker->addAfterAcknowledgmentListener(function () use ($store, $name, &$concurrentWorkerEstablished) {
                $options = self::workerOptions($name);
                $options->setStrategy(SubscriptionOpeningStrategy::takeOver());
                $concurrentWorker = $store->subscriptions()->getSubscriptionWorker($options, User::class);
                $concurrentWorker->addOnEstablishedSubscriptionConnection(
                    function () use ($concurrentWorker, &$concurrentWorkerEstablished) {
                        $concurrentWorkerEstablished = true;
                        $concurrentWorker->close();
                    }
                );
                $concurrentWorker->run(fn() => null);
            });

            $users = 0;
            try {
                $worker->run(function (SubscriptionBatch $batch) use (&$users) {
                    $users += $batch->getNumberOfItemsInBatch();
                });
                $this->fail("Expected the overtaken worker to stop");
            } catch (SubscriptionInUseException) {
            }

            $this->assertEquals(1, $users);
            $this->assertTrue($concurrentWorkerEstablished);
            $this->assertTrue($worker->getStatus()->getState()->isFaulted());
        } finally {
            $store->close();
        }
    }

    public function testWaitOnSubscriptionTaskWhenSubscriptionIsDeleted(): void
    {
        $store = $this->getDocumentStore("t4_signaling");
        try {
            $name = $store->subscriptions()->create(User::class);
            $worker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions($name), User::class);

            $worker->addAfterAcknowledgmentListener(function () use ($store, $name) {
                $store->subscriptions()->delete($name);
            });

            self::storeUser($store);

            $users = 0;
            try {
                $worker->run(function (SubscriptionBatch $batch) use (&$users) {
                    $users += $batch->getNumberOfItemsInBatch();
                });
                $this->fail("Expected the worker of a deleted subscription to stop");
            } catch (SubscriptionDoesNotExistException) {
            }

            $this->assertEquals(1, $users);
            $this->assertTrue($worker->getStatus()->getState()->isFaulted());
        } finally {
            $store->close();
        }
    }

    public function testWaitOnSubscriptionStopDueToSubscriberError(): void
    {
        $store = $this->getDocumentStore("t4_signaling");
        try {
            $name = $store->subscriptions()->create(User::class);
            $worker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions($name), User::class);

            self::storeUser($store);

            try {
                $worker->run(fn() => throw new TypeError());
                $this->fail("Expected the subscriber error to stop the worker");
            } catch (SubscriberErrorException $e) {
                $this->assertInstanceOf(TypeError::class, $e->getPrevious());
            }
        } finally {
            $store->close();
        }
    }
}
