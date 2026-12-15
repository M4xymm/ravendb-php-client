<?php

namespace tests\RavenDB\Test\MailingList\_Stacey2Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class Stacey2Test extends RemoteTestBase
{
    public function testLoadWithInclude(): void
    {
        $store = $this->getDocumentStore('t19_load_with_include');
        try {
            $aggregate = new Company();
            $aggregate->setName('First');

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);
                $session->store($aggregate);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $bridge = new Bridge();
            $bridge->setAggregates([$aggregate->getId()]);
            $root = new Root();
            $root->setBridge($bridge);

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);
                $session->store($root);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->load(Company::class, $aggregate->getId()));
            } finally {
                $session->close();
            }

            $this->assertLoadWithIncludeMakesOneRequest($store, $root->getId(), $aggregate->getId());
            $this->assertLoadWithIncludeMakesOneRequest($store, $root->getId(), $aggregate->getId());
        } finally {
            $store->close();
        }
    }

    private function assertLoadWithIncludeMakesOneRequest(DocumentStoreInterface $store, string $rootId, string $aggregateId): void
    {
        $session = $store->openSession();
        try {
            $session->advanced()->setUseOptimisticConcurrency(true);

            $loadedRoot = $session->include('bridge.aggregates')->load(Root::class, $rootId);
            $loadedAggregate = $session->load(Company::class, $aggregateId);

            $this->assertNotNull($loadedRoot);
            $this->assertNotNull($loadedAggregate);
            $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
        } finally {
            $session->close();
        }
    }
}
