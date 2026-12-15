<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\SessionOptions;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_14461Test extends RemoteTestBase
{
    public function testFindByEmptyCollectionShouldWork(): void
    {
        $store = $this->getDocumentStore("t16_14461");
        try {
            $this->assertLoad($store, [], false);
            $this->assertLoad($store, [], true);

            $this->assertLoad($store, [""], false);
            $this->assertLoad($store, [""], true);
        } finally {
            $store->close();
        }
    }

    private function assertLoad(DocumentStoreInterface $store, array $ids, bool $noTracking): void
    {
        $options = new SessionOptions();
        $options->setNoTracking($noTracking);

        $session = $store->openSession($options);
        try {
            $objects = $session->load(Company::class, $ids);

            $this->assertNotNull($objects);
            $this->assertEmpty($objects);
        } finally {
            $session->close();
        }

        $session = $store->openSession($options);
        try {
            $objects = $session->advanced()->lazily()->load(Company::class, $ids)->getValue();

            $this->assertNotNull($objects);
            $this->assertEmpty($objects);
        } finally {
            $session->close();
        }
    }

    public function testLoadWithNoTrackingShouldWork(): void
    {
        $store = $this->getDocumentStore("t17b_14461");
        try {
            foreach ([false, true] as $noTracking) {
                $options = new SessionOptions();
                $options->setNoTracking($noTracking);

                $session = $store->openSession($options);
                try {
                    $this->assertNull($session->load(Company::class, "orders/1"));
                } finally {
                    $session->close();
                }

                $session = $store->openSession($options);
                try {
                    $this->assertNull($session->advanced()->lazily()->load(Company::class, "orders/1")->getValue());
                } finally {
                    $session->close();
                }

                $session = $store->openSession($options);
                try {
                    $this->assertEmpty($session->advanced()->loadStartingWith(Company::class, "orders/"));
                } finally {
                    $session->close();
                }

                $session = $store->openSession($options);
                try {
                    $this->assertEmpty($session->advanced()->lazily()->loadStartingWith(Company::class, "orders/")->getValue());
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }
}
