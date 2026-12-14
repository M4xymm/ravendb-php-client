<?php

namespace tests\RavenDB\Test\Client\Subscriptions;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\GetOngoingTaskInfoOperation;
use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskSubscription;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskType;
use RavenDB\Documents\Operations\OngoingTasks\ToggleOngoingTaskStateOperation;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionOpeningStrategy;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionInUseException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Infrastructure\Orders\Order;
use tests\RavenDB\RemoteTestBase;

class SubscriptionsTest extends RemoteTestBase
{
    private static function workerOptions(string $subscriptionName): SubscriptionWorkerOptions
    {
        $options = new SubscriptionWorkerOptions($subscriptionName);
        $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
        $options->setMaxErroneousPeriod(Duration::ofSeconds(5));
        return $options;
    }

    private static function storeUsers(DocumentStore $store, int $count): void
    {
        $session = $store->openSession();
        try {
            for ($i = 0; $i < $count; $i++) {
                $user = new User();
                $user->setName("UserNo" . $i);
                $session->store($user);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function createSubscriptionAfterFirstUser(DocumentStore $store, int $usersAfterStartingPoint): string
    {
        self::storeUsers($store, 1);
        $lastChangeVector = $store->maintenance()->send(new GetStatisticsOperation())->getDatabaseChangeVector();
        self::storeUsers($store, $usersAfterStartingPoint);

        $options = new SubscriptionCreationOptions();
        $options->setQuery("from Users");
        $options->setChangeVector($lastChangeVector);
        return $store->subscriptions()->create($options);
    }

    public function testCreateSubscription(): void
    {
        $store = $this->getDocumentStore("t4_subscriptions");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setQuery("from People");
            $name = $store->subscriptions()->create($options);

            $subscriptions = $store->subscriptions()->getSubscriptions(0, 10);
            $state = $store->subscriptions()->getSubscriptionState($name);

            $this->assertCount(1, $subscriptions);
            $this->assertEquals("from People", $subscriptions[0]->getQuery());
            $this->assertNull($subscriptions[0]->getChangeVectorForNextBatchStartingPoint());
            $this->assertEquals($name, $subscriptions[0]->getSubscriptionName());
            $this->assertEquals($state->getSubscriptionId(), $subscriptions[0]->getSubscriptionId());
        } finally {
            $store->close();
        }
    }

    public function testBasicSubscription(): void
    {
        $store = $this->getDocumentStore("t4_subscriptions");
        try {
            $name = self::createSubscriptionAfterFirstUser($store, 5);

            $options = self::workerOptions($name);
            $options->setCloseWhenNoDocsLeft(true);
            $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

            $names = [];
            try {
                $worker->run(function (SubscriptionBatch $batch) use (&$names) {
                    foreach ($batch->getItems() as $item) {
                        $names[] = $item->getResult()->getName();
                    }
                });
                $this->fail("Expected the subscription to be closed when no documents are left");
            } catch (SubscriptionClosedException $e) {
                $this->assertTrue($e->isNoDocsLeft());
            }

            $this->assertEquals(["UserNo0", "UserNo1", "UserNo2", "UserNo3", "UserNo4"], $names);
        } finally {
            $store->close();
        }
    }

    public function testBasicSubscriptionReceivesDocumentsStoredWhileRunning(): void
    {
        $store = $this->getDocumentStore("t4_subscriptions");
        try {
            $name = self::createSubscriptionAfterFirstUser($store, 5);

            $worker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions($name), User::class);

            $received = 0;
            $batchSizes = [];
            $worker->run(function (SubscriptionBatch $batch) use ($store, $worker, &$received, &$batchSizes) {
                $received += $batch->getNumberOfItemsInBatch();
                $batchSizes[] = $batch->getNumberOfItemsInBatch();
                if ($received >= 7) {
                    $worker->close();
                    return;
                }
                if ($received >= 5) {
                    self::storeUsers($store, 1);
                }
            });

            $this->assertEquals(7, $received);
            $this->assertEquals([1, 1], array_slice($batchSizes, -2));
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionSimpleTakeOverStrategy(): void
    {
        $store = $this->getDocumentStore("t4_subscriptions");
        try {
            $name = self::createSubscriptionAfterFirstUser($store, 5);

            $acceptedWorker = $store->subscriptions()->getSubscriptionWorker(self::workerOptions($name), User::class);

            $acceptedItems = 0;
            $takingOverItems = 0;
            $takeOverStarted = false;

            $acceptedWorker->addAfterAcknowledgmentListener(
                function () use ($store, $name, &$acceptedItems, &$takingOverItems, &$takeOverStarted) {
                    if ($acceptedItems < 5 || $takeOverStarted) {
                        return;
                    }
                    $takeOverStarted = true;

                    $options = self::workerOptions($name);
                    $options->setStrategy(SubscriptionOpeningStrategy::takeOver());
                    $takingOverWorker = $store->subscriptions()->getSubscriptionWorker($options, User::class);
                    $takingOverWorker->addOnEstablishedSubscriptionConnection(fn() => self::storeUsers($store, 5));
                    $takingOverWorker->run(function (SubscriptionBatch $batch) use ($takingOverWorker, &$takingOverItems) {
                        $takingOverItems += $batch->getNumberOfItemsInBatch();
                        if ($takingOverItems >= 5) {
                            $takingOverWorker->close();
                        }
                    });
                }
            );

            try {
                $acceptedWorker->run(function (SubscriptionBatch $batch) use (&$acceptedItems) {
                    $acceptedItems += $batch->getNumberOfItemsInBatch();
                });
                $this->fail("Expected the accepted worker to be taken over");
            } catch (SubscriptionInUseException) {
            }

            $this->assertEquals(5, $acceptedItems);
            $this->assertEquals(5, $takingOverItems);
            $this->assertTrue($acceptedWorker->getStatus()->getState()->isFaulted());
        } finally {
            $store->close();
        }
    }

    public function testCanDisableSubscription(): void
    {
        $store = $this->getDocumentStore("t4_subscriptions");
        try {
            $name = $store->subscriptions()->create(Order::class);

            /** @var OngoingTaskSubscription $ongoingTask */
            $ongoingTask = $store->maintenance()->send(new GetOngoingTaskInfoOperation($name, OngoingTaskType::subscription()));
            $this->assertFalse($ongoingTask->isDisabled());

            $store->maintenance()->send(
                new ToggleOngoingTaskStateOperation($ongoingTask->getTaskId(), OngoingTaskType::subscription(), true)
            );

            /** @var OngoingTaskSubscription $ongoingTask */
            $ongoingTask = $store->maintenance()->send(new GetOngoingTaskInfoOperation($name, OngoingTaskType::subscription()));
            $this->assertTrue($ongoingTask->isDisabled());
        } finally {
            $store->close();
        }
    }
}
