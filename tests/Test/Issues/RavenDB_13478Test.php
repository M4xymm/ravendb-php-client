<?php

namespace tests\RavenDB\Test\Issues;

use Closure;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Session\Loaders\SubscriptionIncludeBuilderInterface;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\Infrastructure\Orders\Product;
use tests\RavenDB\RemoteTestBase;

class RavenDB_13478Test extends RemoteTestBase
{
    public function testCanIncludeCountersInSubscriptions(): void
    {
        $store = $this->getDocumentStore("t5_13478");
        try {
            $session = $store->openSession();
            try {
                $product = new Product();
                $session->store($product);
                $session->countersFor($product)->increment("Likes", 3);
                $session->countersFor($product)->increment("Dislikes", 5);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertSubscription($store, fn(SubscriptionIncludeBuilderInterface $b) => $b->includeCounter("Likes")->includeCounter("Dislikes"), 0);
            $this->assertSubscription($store, fn(SubscriptionIncludeBuilderInterface $b) => $b->includeAllCounters(), 0);
            $this->assertSubscription($store, fn(SubscriptionIncludeBuilderInterface $b) => $b->includeCounter("Likes"), 1);
            $this->assertSubscription($store, null, 2);
        } finally {
            $store->close();
        }
    }

    private function assertSubscription(DocumentStore $store, ?Closure $includes, int $expectedNumberOfRequests): void
    {
        $options = new SubscriptionCreationOptions();
        $options->setIncludes($includes);
        $name = $store->subscriptions()->create(Product::class, $options);

        $worker = $store->subscriptions()->getSubscriptionWorker($name, Product::class);

        $observed = [];
        $worker->run(function (SubscriptionBatch $batch) use ($worker, &$observed) {
            $session = $batch->openSession();
            try {
                foreach ($batch->getItems() as $item) {
                    $product = $session->load(Product::class, $item->getId());
                    $observed[] = $product === $item->getResult();
                    $observed[] = $session->countersFor($product)->get("Likes");
                    $observed[] = $session->countersFor($product)->get("Dislikes");
                }
                $observed[] = $session->advanced()->getNumberOfRequests();
            } finally {
                $session->close();
            }
            $worker->close();
        });

        $store->subscriptions()->delete($name);

        $this->assertEquals([true, 3, 5, $expectedNumberOfRequests], $observed);
    }
}
