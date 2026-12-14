<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8383Test extends RemoteTestBase
{
    public function testRunningSubscriptionOnNonExistentCollectionShouldNotThrow(): void
    {
        $store = $this->getDocumentStore("t4_8383");
        try {
            $name = $store->subscriptions()->create(User::class);
            $options = new SubscriptionWorkerOptions($name);
            $options->setCloseWhenNoDocsLeft(true);
            $options->setTimeToWaitBeforeConnectionRetry(Duration::ofSeconds(5));
            $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

            try {
                $worker->run(fn() => null);
                $this->fail("Expected the subscription to be closed when no documents are left");
            } catch (SubscriptionClosedException $e) {
                $this->assertTrue($e->isNoDocsLeft());
            }
        } finally {
            $store->close();
        }
    }
}
