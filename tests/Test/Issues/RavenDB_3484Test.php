<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionOpeningStrategy;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3484Test extends RemoteTestBase
{
    public function testOpenIfFreeShouldBeDefaultStrategy(): void
    {
        $this->assertTrue((new SubscriptionWorkerOptions("test"))->getStrategy()->isOpenIfFree());
    }

    public function testShouldOpenSubscriptionWithWaitForFreeStrategyWhenItIsNotInUseByAnotherClient(): void
    {
        $store = $this->getDocumentStore("t4_3484");
        try {
            $name = $store->subscriptions()->create(User::class);

            $options = new SubscriptionWorkerOptions($name);
            $options->setStrategy(SubscriptionOpeningStrategy::waitForFree());
            $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
            $options->setMaxErroneousPeriod(Duration::ofSeconds(5));
            $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

            $session = $store->openSession();
            try {
                $session->store(new User());
                $session->store(new User());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $items = [];
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$items) {
                foreach ($batch->getItems() as $item) {
                    $items[] = $item->getResult();
                }
                if (count($items) >= 2) {
                    $worker->close();
                }
            });

            $this->assertCount(2, $items);
            $this->assertContainsOnlyInstancesOf(User::class, $items);
        } finally {
            $store->close();
        }
    }
}
