<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Session\SessionOptions;
use tests\RavenDB\Infrastructure\Orders\Product;
use tests\RavenDB\RemoteTestBase;

class RavenDB_23188Test extends RemoteTestBase
{
    public function testOnSession(): void
    {
        $store = $this->getDocumentStore("t15_23188");
        try {
            $options = new SessionOptions();
            $options->setNoCaching(true);
            $session = $store->openSession($options);
            try {
                $session->query(Product::class)->toList();
                $this->assertEquals(0, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }

        $store = $this->getDocumentStore("t15_23188");
        try {
            $session = $store->openSession(new SessionOptions());
            try {
                $session->query(Product::class)->toList();
                $this->assertEquals(1, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testOnQuery(): void
    {
        $store = $this->getDocumentStore("t15_23188");
        try {
            $session = $store->openSession();
            try {
                $session->advanced()->documentQuery(Product::class)->noCaching()->toList();
                $this->assertEquals(0, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->documentQuery(Product::class)->toList();
                $this->assertEquals(1, $session->advanced()->getRequestExecutor()->getCache()->getNumberOfItems());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
