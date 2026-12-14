<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Type\Duration;
use Throwable;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9512Test extends RemoteTestBase
{
    public function testAbortWhenNoDocsLeft(): void
    {
        $store = $this->getDocumentStore("t4_9512");
        try {
            $session = $store->openSession();
            try {
                $session->store(new User());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $name = $store->subscriptions()->create(User::class);
            $options = new SubscriptionWorkerOptions($name);
            $options->setCloseWhenNoDocsLeft(true);
            $options->setTimeToWaitBeforeConnectionRetry(Duration::ofSeconds(5));
            $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

            $actions = [];
            $worker->addOnSubscriptionConnectionRetry(function (Throwable $e) use (&$actions) {
                $actions[] = "OnSubscriptionConnectionRetry: " . $e->getMessage();
            });
            $worker->addOnUnexpectedSubscriptionError(function (Throwable $e) use (&$actions) {
                $actions[] = "OnUnexpectedSubscriptionError: " . $e->getMessage();
            });
            $worker->addAfterAcknowledgmentListener(function (SubscriptionBatch $batch) use (&$actions) {
                $actions[] = "AfterAcknowledgment ids: " . implode(", ", array_map(fn($item) => $item->getId(), $batch->getItems()));
            });

            try {
                $worker->run(fn() => null);
                $this->fail("Expected the subscription to be closed when no documents are left");
            } catch (SubscriptionClosedException $e) {
                $this->assertTrue($e->isNoDocsLeft());
            }

            $this->assertEquals(["AfterAcknowledgment ids: users/1-A"], $actions);
        } finally {
            $store->close();
        }
    }
}
