<?php

namespace tests\RavenDB\Test\Issues;

use Closure;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\Loaders\IncludeBuilder;
use RavenDB\Documents\Session\SessionOptions;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Infrastructure\Entity\Employee;
use tests\RavenDB\Infrastructure\Entity\Order;
use tests\RavenDB\RemoteTestBase;

class RavenDB_21339Test extends RemoteTestBase
{
    public function testUsingIncludesInNonTrackingSessionShouldThrow(): void
    {
        $store = $this->getDocumentStore("t16_21339");
        try {
            $session = $store->openSession();
            try {
                $employee = new Employee();
                $session->store($employee, "employees/1");
                $order = new Order();
                $order->setEmployee("employees/1");
                $session->store($order, "orders/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertThrowsInNonTrackingSession($store, fn(DocumentSessionInterface $session) => $session->load(
                Order::class,
                "orders/1",
                fn(IncludeBuilder $includes) => $includes->includeDocuments("employee")
            ));
            $this->assertThrowsInNonTrackingSession($store, fn(DocumentSessionInterface $session) => $session->query(Order::class)->include("employee")->toList());
            $this->assertThrowsInNonTrackingSession($store, fn(DocumentSessionInterface $session) => $session->advanced()->documentQuery(Order::class)->include("employee")->toList());
        } finally {
            $store->close();
        }
    }

    private function assertThrowsInNonTrackingSession(DocumentStoreInterface $store, Closure $action): void
    {
        $options = new SessionOptions();
        $options->setNoTracking(true);

        $session = $store->openSession($options);
        try {
            $action($session);
            $this->fail("Expected IllegalStateException");
        } catch (IllegalStateException $e) {
            $this->assertStringContainsString("Cannot register includes when NoTracking is enabled", $e->getMessage());
        } finally {
            $session->close();
        }
    }
}
