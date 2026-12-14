<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionDoesNotExistException;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4645Test extends RemoteTestBase
{
    private static function storeCompanies(DocumentStore $store, int $count): void
    {
        $session = $store->openSession();
        try {
            for ($i = 0; $i < $count; $i++) {
                $session->store(new Company());
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    public function testShouldStopPullingTaskWhenSubscriptionIsDeleted(): void
    {
        $store = $this->getDocumentStore("t4_4645");
        try {
            self::storeCompanies($store, 10);

            $name = $store->subscriptions()->create(Company::class);
            $options = new SubscriptionWorkerOptions($name);
            $options->setMaxDocsPerBatch(5);
            $options->setTimeToWaitBeforeConnectionRetry(Duration::ofMillis(100));
            $options->setMaxErroneousPeriod(Duration::ofSeconds(5));
            $worker = $store->subscriptions()->getSubscriptionWorker($options);

            $received = 0;
            try {
                $worker->run(function (SubscriptionBatch $batch) use ($store, $name, &$received) {
                    $received += $batch->getNumberOfItemsInBatch();
                    if ($received === 10) {
                        $store->subscriptions()->delete($name);
                        self::storeCompanies($store, 2);
                    }
                });
                $this->fail("Expected the worker of a deleted subscription to stop");
            } catch (SubscriptionDoesNotExistException) {
            }

            $this->assertEquals(10, $received);
        } finally {
            $store->close();
        }
    }
}
