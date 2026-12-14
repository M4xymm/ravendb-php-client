<?php

namespace tests\RavenDB\Test\Issues;

use Closure;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Exceptions\IllegalStateException;
use Throwable;
use tests\RavenDB\Infrastructure\Orders\Order;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11250Test extends RemoteTestBase
{
    private function assertThrowsOnUninitializedStore(DocumentStoreInterface $store, Closure $action): void
    {
        $uninitializedStore = new DocumentStore($store->getUrls(), $store->getDatabase());
        try {
            $action($uninitializedStore);
            $this->fail("Expected IllegalStateException for an uninitialized store");
        } catch (Throwable $e) {
            $this->assertInstanceOf(IllegalStateException::class, $e);
        } finally {
            $uninitializedStore->close();
        }
    }

    public function testSubscriptionShouldNotAllowStartWorkingIfItsStoreIsNotInitialized(): void
    {
        $store = $this->getDocumentStore("t4_11250");
        try {
            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->create(Order::class));

            $name = $store->subscriptions()->create(Order::class);

            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->getSubscriptionWorker($name, Order::class));
            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->delete($name));
            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->getSubscriptionState($name));
            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->getSubscriptions(0, 1));
            $this->assertThrowsOnUninitializedStore($store, fn(DocumentStore $s) => $s->subscriptions()->dropConnection($name));
        } finally {
            $store->close();
        }
    }
}
