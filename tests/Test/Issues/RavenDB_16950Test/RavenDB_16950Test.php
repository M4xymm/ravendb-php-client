<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16950Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_16950Test extends RemoteTestBase
{
    public function testCheckIfDecimalValueNotChangesAfterComputation(): void
    {
        $store = $this->getDocumentStore("t16_16950");
        try {
            $session = $store->openSession();
            try {
                $location = new Location();
                $location->setLatitude(52.5020656);
                $location->setLongitude(13.6479345);
                $shipTo = new Address();
                $shipTo->setLocation($location);
                $order = new Order();
                $order->setShipTo($shipTo);
                $session->store($order, "orders/823-A");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $order = $session->load(Order::class, "orders/823-A");
                $location = $order->getShipTo()->getLocation();
                $location->setLatitude($location->getLatitude());

                $this->assertCount(0, $session->advanced()->whatChanged());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
