<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Session\Loaders\SubscriptionIncludeBuilderInterface;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\Infrastructure\Orders\Category;
use tests\RavenDB\Infrastructure\Orders\Order;
use tests\RavenDB\Infrastructure\Orders\OrderLine;
use tests\RavenDB\Infrastructure\Orders\OrderLineList;
use tests\RavenDB\Infrastructure\Orders\Product;
use tests\RavenDB\Infrastructure\Orders\Supplier;
use tests\RavenDB\RemoteTestBase;

class RavenDB_12257Test extends RemoteTestBase
{
    public function testCanUseSubscriptionIncludesViaStronglyTypedApi(): void
    {
        $store = $this->getDocumentStore("t5_12257");
        try {
            $session = $store->openSession();
            try {
                $category = new Category();
                $supplier = new Supplier();
                $product = new Product();

                $session->store($category);
                $session->store($supplier);
                $session->store($product);

                $product->setCategory($category->getId());
                $product->setSupplier($supplier->getId());

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setIncludes(fn(SubscriptionIncludeBuilderInterface $builder) => $builder
                ->includeDocuments("category")
                ->includeDocuments("supplier"));
            $name = $store->subscriptions()->create(Product::class, $options);

            $worker = $store->subscriptions()->getSubscriptionWorker($name, Product::class);

            $loaded = [];
            $requests = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$loaded, &$requests) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        /** @var Product $product */
                        $product = $item->getResult();
                        $loaded[] = $session->load(Category::class, $product->getCategory()) !== null;
                        $loaded[] = $session->load(Supplier::class, $product->getSupplier()) !== null;
                        $loaded[] = $session->load(Product::class, $item->getId()) === $product;
                    }
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertEquals([true, true, true], $loaded);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }

    public function testCanUseSubscriptionIncludesOnArraysViaStronglyTypedApi(): void
    {
        $store = $this->getDocumentStore("t5_12257");
        try {
            $session = $store->openSession();
            try {
                $product1 = new Product();
                $product1->setName("P1");
                $product2 = new Product();
                $product2->setName("P2");
                $session->store($product1);
                $session->store($product2);

                $session->store(self::order($product1->getId(), $product2->getId()));
                $session->store(self::order($product2->getId()));

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setIncludes(fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeDocuments("lines[].product"));
            $name = $store->subscriptions()->create(Order::class, $options);

            $worker = $store->subscriptions()->getSubscriptionWorker($name, Order::class);

            $counts = [];
            $requests = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$counts, &$requests) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        /** @var Order $order */
                        $order = $item->getResult();
                        $productIds = array_map(fn(OrderLine $line) => $line->getProduct(), $order->getLines()->getArrayCopy());
                        $products = array_filter($session->load(Product::class, $productIds)->getArrayCopy());
                        $counts[] = [count($products), count($productIds)];
                    }
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertEquals([[2, 2], [1, 1]], $counts);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }

    private static function order(string ...$productIds): Order
    {
        $lines = new OrderLineList();
        foreach ($productIds as $productId) {
            $line = new OrderLine();
            $line->setProduct($productId);
            $lines->append($line);
        }

        $order = new Order();
        $order->setLines($lines);
        return $order;
    }
}
