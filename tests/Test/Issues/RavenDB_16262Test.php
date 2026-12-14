<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Session\Loaders\SubscriptionIncludeBuilderInterface;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\Infrastructure\Orders\Product;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16262Test extends RemoteTestBase
{
    public function testCanIncludeCountersInSubscriptionsEvenIfTheyDoNotExist(): void
    {
        $store = $this->getDocumentStore("t5_16262");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Product(), "products/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setIncludes(fn(SubscriptionIncludeBuilderInterface $b) => $b->includeCounter("Likes")->includeCounter("Dislikes"));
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

            $this->assertSame([true, null, null, 0], $observed);
        } finally {
            $store->close();
        }
    }
}
