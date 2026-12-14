<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorker;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_12259Test extends RemoteTestBase
{
    public function testProjectionsShouldHaveProperMetadataSetInSubscriptions(): void
    {
        $store = $this->getDocumentStore("t5_12259");
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("HR");
                $session->store($company, "companies/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setQuery("from Companies as doc select { Name: doc.name }");
            $name = $store->subscriptions()->create($options);

            $observed = $this->observeFirstItem($store->subscriptions()->getSubscriptionWorker($name));

            $this->assertEquals(1, $observed['items']);
            $this->assertEquals("HR", $observed['name']);
            $this->assertTrue($observed['projection']);
            $this->assertEquals([0, 1], $observed['requests']);

            $name = $store->subscriptions()->create(Company::class);

            // a raw array result cannot be tracked by the session, so the plain document check uses a typed worker
            $observed = $this->observeFirstItem($store->subscriptions()->getSubscriptionWorker($name, Company::class));

            $this->assertEquals(1, $observed['items']);
            $this->assertEquals("HR", $observed['name']);
            $this->assertFalse($observed['projection']);
            $this->assertEquals([0, 0], $observed['requests']);
        } finally {
            $store->close();
        }
    }

    private function observeFirstItem(SubscriptionWorker $worker): array
    {
        $observed = [];
        $worker->run(function (SubscriptionBatch $batch) use ($worker, &$observed) {
            $item = $batch->getItems()[0];

            $observed['items'] = $batch->getNumberOfItemsInBatch();
            $observed['name'] = $item->getRawResult()['Name'] ?? $item->getRawResult()['name'];
            $observed['projection'] = $item->getMetadata()->containsKey(DocumentsMetadata::PROJECTION)
                && $item->getMetadata()->getBoolean(DocumentsMetadata::PROJECTION);

            $session = $batch->openSession();
            try {
                $before = $session->advanced()->getNumberOfRequests();
                $session->load(Company::class, "companies/1");
                $observed['requests'] = [$before, $session->advanced()->getNumberOfRequests()];
            } finally {
                $session->close();
            }

            $worker->close();
        });
        return $observed;
    }
}
