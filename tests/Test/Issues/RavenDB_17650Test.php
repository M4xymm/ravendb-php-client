<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\ToggleDatabasesStateOperation;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorker;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Database\DatabaseDisabledException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionInvalidStateException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17650Test extends RemoteTestBase
{
    private const SUBSCRIPTION_NAME = "BackgroundSubscriptionWorker";

    public function testShouldThrowDatabaseDisabledExceptionWhenMaxErroneousPeriodWasPassed(): void
    {
        $store = $this->getDocumentStore("t5_17650");
        try {
            $worker = self::prepareWorker($store);

            self::disableDatabase($store);

            $this->assertRunFailsBecauseDatabaseIsDisabled($worker, fn() => null);
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowDatabaseDisabledExceptionWhenMaxErroneousPeriodWasPassedDuringSubscriptionInProgress(): void
    {
        $store = $this->getDocumentStore("t5_17650");
        try {
            $worker = self::prepareWorker($store);

            $batches = 0;
            $this->assertRunFailsBecauseDatabaseIsDisabled($worker, function () use ($store, &$batches) {
                if ($batches++ === 0) {
                    self::disableDatabase($store);
                }
            });

            $this->assertEquals(1, $batches);
        } finally {
            $store->close();
        }
    }

    private function assertRunFailsBecauseDatabaseIsDisabled(SubscriptionWorker $worker, \Closure $processDocuments): void
    {
        try {
            $worker->run($processDocuments);
            $this->fail("Expected the worker to give up on the disabled database");
        } catch (SubscriptionInvalidStateException $e) {
            $this->assertInstanceOf(DatabaseDisabledException::class, $e->getPrevious());
        }
    }

    private static function prepareWorker(DocumentStore $store): SubscriptionWorker
    {
        $session = $store->openSession();
        try {
            $user1 = new User();
            $user1->setName("1");
            $session->store($user1, "User/33-A");

            $user2 = new User();
            $user2->setName("2");
            $session->store($user2);

            $session->saveChanges();
        } finally {
            $session->close();
        }

        $options = new SubscriptionCreationOptions();
        $options->setName(self::SUBSCRIPTION_NAME);
        $store->subscriptions()->create(User::class, $options);

        $workerOptions = new SubscriptionWorkerOptions(self::SUBSCRIPTION_NAME);
        $workerOptions->setMaxErroneousPeriod(Duration::ofMillis(0));
        $workerOptions->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
        return $store->subscriptions()->getSubscriptionWorker($workerOptions, User::class);
    }

    private static function disableDatabase(DocumentStore $store): void
    {
        $result = $store->maintenance()->server()->send(new ToggleDatabasesStateOperation($store->getDatabase(), true));
        self::assertTrue($result->isSuccess());
        self::assertTrue($result->isDisabled());
    }
}
