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
}
