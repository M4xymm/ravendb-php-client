<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17624Test;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionDoesNotExistException;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17624Test extends RemoteTestBase
{
    private const SUBSCRIPTION_NAME = "BackgroundSubscriptionWorker";

    public function testForbidOpeningMoreThenOneSessionPerSubscriptionBatch(): void
    {
        $store = $this->getDocumentStore("t5_17624");
        try {
            self::storeCommands($store);

            try {
                $store->subscriptions()->getSubscriptionState(self::SUBSCRIPTION_NAME);
            } catch (SubscriptionDoesNotExistException) {
                $options = new SubscriptionCreationOptions();
                $options->setName(self::SUBSCRIPTION_NAME);
                $options->setQuery("from Commands where processedOn = null");
                $store->subscriptions()->create($options);
            }

            $worker = $store->subscriptions()->getSubscriptionWorker(new SubscriptionWorkerOptions(self::SUBSCRIPTION_NAME), Command::class);

            $exception = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$exception) {
                $batch->openSession()->close();

                try {
                    $batch->openSession();
                } catch (IllegalStateException $e) {
                    $exception = $e;
                }

                $worker->close();
            });

            $this->assertNotNull($exception);
            $this->assertEquals("Session can only be opened once per each Subscription batch", $exception->getMessage());
        } finally {
            $store->close();
        }
    }

    public function testClearSessionOpenedWhenBatchIsReused(): void
    {
        $store = $this->getDocumentStore("t5_17624");
        try {
            self::storeCommands($store);

            $options = new SubscriptionCreationOptions();
            $options->setName(self::SUBSCRIPTION_NAME);
            $store->subscriptions()->create(Command::class, $options);

            $workerOptions = new SubscriptionWorkerOptions(self::SUBSCRIPTION_NAME);
            $workerOptions->setMaxDocsPerBatch(1);
            $workerOptions->setCloseWhenNoDocsLeft(true);
            $worker = $store->subscriptions()->getSubscriptionWorker($workerOptions, Command::class);

            $batches = 0;
            try {
                $worker->run(function (SubscriptionBatch $batch) use (&$batches) {
                    $batch->openSession()->close();
                    $batches++;
                });
                $this->fail("Expected the subscription to be closed when no documents are left");
            } catch (SubscriptionClosedException $e) {
                $this->assertTrue($e->isNoDocsLeft());
            }

            $this->assertEquals(2, $batches);
        } finally {
            $store->close();
        }
    }

    private static function storeCommands(DocumentStore $store): void
    {
        $session = $store->openSession();
        try {
            $session->store(new Command(1));
            $session->store(new Command(2));
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
