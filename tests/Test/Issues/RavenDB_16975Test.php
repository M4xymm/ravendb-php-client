<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Issues\RavenDB_11166Test\Person;

class RavenDB_16975Test extends RemoteTestBase
{
    public function testShouldNotSendIncludeMessage(): void
    {
        $this->assertNoIncludesAreSent("from People");
    }

    public function testShouldNotSendIncludeMessageViaJavaScript(): void
    {
        $this->assertNoIncludesAreSent(<<<'RQL'
            declare function f(p) {
                return p;
            }
            from People as people
            select f(people)
            RQL);
    }

    private function assertNoIncludesAreSent(string $query): void
    {
        $store = $this->getDocumentStore("t5_16975");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Person("Arava"), "people/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setQuery($query);
            $id = $store->subscriptions()->create($options);

            $worker = $store->subscriptions()->getSubscriptionWorker($id, Person::class);

            $items = null;
            $includes = null;
            $requests = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$items, &$includes, &$requests) {
                $items = $batch->getNumberOfItemsInBatch();
                $session = $batch->openSession();
                try {
                    $includes = $batch->getNumberOfIncludes();
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertEquals(1, $items);
            $this->assertEquals(0, $includes);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }
}
