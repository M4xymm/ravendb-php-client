<?php

namespace tests\RavenDB\Test\Issues\RavenDB_11166Test;

use RavenDB\Documents\Operations\Revisions\ConfigureRevisionsOperation;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use RavenDB\Documents\Subscriptions\Revision;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorker;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11166Test extends RemoteTestBase
{
    public function testCanUseSubscriptionWithIncludes(): void
    {
        $this->assertOwnersAreIncluded("from Dogs include owner");
    }

    public function testCanUseSubscriptionWithIncludesViaJavaScript(): void
    {
        $this->assertOwnersAreIncluded(<<<'RQL'
            declare function f(d) {
                include(d.owner);
                return d;
            }
            from Dogs as dog
            select f(dog)
            RQL);
    }

    public function testCanUseSubscriptionRevisionsWithIncludes(): void
    {
        $this->assertRevisionOwnersAreIncluded("from Dogs (Revisions = true) as d include d.Current.owner, d.Previous.owner");
    }

    public function testCanUseSubscriptionRevisionsWithIncludesViaJavaScript(): void
    {
        $this->assertRevisionOwnersAreIncluded(<<<'RQL'
            declare function f(d) {
                include(d.Current.owner);
                include(d.Previous.owner);
                return d;
            }
            from Dogs (Revisions = true) as dog
            select f(dog)
            RQL);
    }

    public function testCanUseSubscriptionWithIncludes2(): void
    {
        $store = $this->getDocumentStore("t5_11166");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Person("Arava"), "people/1");
                $session->store(new Dog("Oscar", "people/1"));
                $session->store(new Dog("Oscar2", "People/2"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $id = $store->subscriptions()->create(self::query("from Dogs include owner"));
            $worker = $store->subscriptions()->getSubscriptionWorker($id, Dog::class);

            $owners = [];
            $sameDogs = true;
            $requests = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$owners, &$sameDogs, &$requests) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        /** @var Dog $dog */
                        $dog = $item->getResult();
                        $owners[$dog->getOwner()] = $session->load(Person::class, $dog->getOwner());
                        $sameDogs = $sameDogs && $session->load(Dog::class, $item->getId()) === $dog;
                    }
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertCount(2, $owners);
            $this->assertNotNull($owners["people/1"]);
            $this->assertNull($owners["People/2"]);
            $this->assertTrue($sameDogs);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }

    private function assertOwnersAreIncluded(string $query): void
    {
        $store = $this->getDocumentStore("t5_11166");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Person("Arava"), "people/1");
                $session->store(new Dog("Oscar", "people/1"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $id = $store->subscriptions()->create(self::query($query));
            $worker = $store->subscriptions()->getSubscriptionWorker($id, Dog::class);

            $ownerName = null;
            $sameDog = false;
            $requests = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$ownerName, &$sameDog, &$requests) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        /** @var Dog $dog */
                        $dog = $item->getResult();
                        $ownerName = $session->load(Person::class, $dog->getOwner())->getName();
                        $sameDog = $session->load(Dog::class, $item->getId()) === $dog;
                    }
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertEquals("Arava", $ownerName);
            $this->assertTrue($sameDog);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }

    private function assertRevisionOwnersAreIncluded(string $query): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailable($this);

        $store = $this->getDocumentStore("t5_11166_revisions");
        try {
            $configuration = new RevisionsConfiguration();
            $configuration->setCollections(["Dogs" => new RevisionsCollectionConfiguration()]);
            $store->maintenance()->send(new ConfigureRevisionsOperation($configuration));

            $session = $store->openSession();
            try {
                $session->store(new Person("Arava"), "people/1");
                $session->store(new Person("Karmel"), "people/2");
                $session->store(new Dog("Oscar", "people/1"), "dogs/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->store(new Dog("Oscar", "people/2"), "dogs/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $id = $store->subscriptions()->create(self::query($query));
            $worker = $store->subscriptions()->getSubscriptionWorkerForRevisions($id, Dog::class);

            $owners = [];
            $requests = null;
            $this->runUntilUpdateIsSeen($worker, function (SubscriptionBatch $batch) use (&$owners, &$requests) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        /** @var Revision $revision */
                        $revision = $item->getResult();
                        if ($revision->getPrevious() === null) {
                            continue;
                        }

                        $owners[] = [
                            $session->load(Person::class, $revision->getCurrent()->getOwner())->getName(),
                            $session->load(Person::class, $revision->getPrevious()->getOwner())->getName(),
                        ];
                    }
                    $requests = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
            });

            $this->assertEquals([["Karmel", "Arava"]], $owners);
            $this->assertEquals(0, $requests);
        } finally {
            $store->close();
        }
    }

    private function runUntilUpdateIsSeen(SubscriptionWorker $worker, \Closure $processBatch): void
    {
        $worker->run(function (SubscriptionBatch $batch) use ($worker, $processBatch) {
            $processBatch($batch);
            foreach ($batch->getItems() as $item) {
                if ($item->getResult()->getPrevious() !== null) {
                    $worker->close();
                }
            }
        });
    }

    private static function query(string $query): SubscriptionCreationOptions
    {
        $options = new SubscriptionCreationOptions();
        $options->setQuery($query);
        return $options;
    }
}
