<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Database\DatabaseDoesNotExistException;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_7253Test extends RemoteTestBase
{
    public function testSubscriptionShouldStopUponDatabaseDeletion(): void
    {
        $store = $this->getDocumentStore("t5_7253");
        try {
            $subscriptionId = $store->subscriptions()->create(User::class);

            $options = new SubscriptionWorkerOptions($subscriptionId);
            $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(200));
            $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

            $acknowledged = 0;
            $worker->addAfterAcknowledgmentListener(function () use ($store, &$acknowledged) {
                if ($acknowledged++ === 0) {
                    $store->maintenance()->server()->send(new DeleteDatabasesOperation($store->getDatabase(), true));
                }
            });

            $session = $store->openSession();
            try {
                $session->store(new User());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            try {
                $worker->run(fn() => null);
                $this->fail("Expected the worker to stop once its database is deleted");
            } catch (DatabaseDoesNotExistException $e) {
                $this->assertTrue($worker->getStatus()->getState()->isFaulted());
                $this->assertSame($e, $worker->getStatus()->getException());
            }

            $this->assertEquals(1, $acknowledged);
        } finally {
            $store->close();
        }
    }
}
