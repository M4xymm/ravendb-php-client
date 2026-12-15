<?php

namespace tests\RavenDB\Test\Issues\_RDoc_60Test;

use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RDoc_60Test extends RemoteTestBase
{
    public function testIncludeShouldWorkForStringIdentifiers(): void
    {
        $store = $this->getDocumentStore('t19_include_string_ids');
        try {
            $session = $store->openSession();
            try {
                $product = new Company();
                $product->setName('Product 1');
                $session->store($product, 'products/1');

                $order = new Order();
                $order->setId('orders/1');
                $order->setLineItems([['id' => 'lineItems/1', 'productId' => 'products/1']]);
                $session->store($order);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $order = $session->include('lineItems[].productId')->load(Order::class, 'orders/1');

                foreach ($order->getLineItems() as $lineItem) {
                    $this->assertNotNull($session->load(Company::class, $lineItem['productId']));
                }

                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
