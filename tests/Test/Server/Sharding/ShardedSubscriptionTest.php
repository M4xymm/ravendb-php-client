<?php

namespace tests\RavenDB\Test\Server\Sharding;

use Closure;
use DateTime;
use PHPUnit\Framework\Attributes\TestWith;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesRangeType;
use RavenDB\Documents\Session\Loaders\SubscriptionIncludeBuilderInterface;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Primitives\TimeValue;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\DatabaseTopology;
use RavenDB\ServerWide\Sharding\PrefixedShardingSetting;
use RavenDB\ServerWide\Sharding\ShardingConfiguration;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Issues\RavenDB_11166Test\Dog;
use tests\RavenDB\Test\Issues\RavenDB_11166Test\Person;

class ShardedSubscriptionTest extends RemoteTestBase
{
    private bool $prefixedSharding = false;

    protected function customizeDbRecord(DatabaseRecord &$dbRecord): void
    {
        $sharding = new ShardingConfiguration();
        $sharding->setShards([0 => new DatabaseTopology(), 1 => new DatabaseTopology(), 2 => new DatabaseTopology()]);

        if ($this->prefixedSharding) {
            $people = new PrefixedShardingSetting("people/");
            $people->setShards([0]);
            $dogs = new PrefixedShardingSetting("dogs/");
            $dogs->setShards([1, 2]);
            $sharding->setPrefixed([$people, $dogs]);
        }

        $dbRecord->setSharding($sharding);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testCanUseSubscriptionWithDocumentIncludes(bool $prefixedSharding): void
    {
        $this->prefixedSharding = $prefixedSharding;
        $store = $this->getDocumentStore("t5_sharded_subscriptions");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Person("Arava"), "people/1");
                $session->store(new Dog("Oscar", "people/1"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setQuery("from Dogs include owner");
            $id = $store->subscriptions()->create($options);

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

    public function testCanUseSubscriptionWithCountersIncludesWhenAllExist(): void
    {
        $observed = $this->readCountersInSubscription(
            fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeAllCounters(),
            ["Likes", "Dislikes"]
        );

        $this->assertSame(["Likes" => 322, "Dislikes" => 228, "requests" => 0], $observed);
    }

    public function testCanUseSubscriptionWithCountersIncludesWhenWithNonExisting(): void
    {
        $observed = $this->readCountersInSubscription(
            fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeCounters(["Likes", "Subscribes"]),
            ["Likes", "Subscribes"]
        );

        $this->assertSame(["Likes" => 322, "Subscribes" => null, "requests" => 0], $observed);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testCanUseSubscriptionWithCountersIncludesWhenWithAllNonExist(bool $single): void
    {
        if ($single) {
            $observed = $this->readCountersInSubscription(
                fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeCounter("Shares"),
                ["Shares"]
            );
            $this->assertSame(["Shares" => null, "requests" => 0], $observed);
            return;
        }

        $observed = $this->readCountersInSubscription(
            fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeCounters(["Shares", "Subscribes"]),
            ["Shares", "Subscribes"]
        );
        $this->assertSame(["Shares" => null, "Subscribes" => null, "requests" => 0], $observed);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testCanCreateSubscriptionWithIncludeTimeSeriesAllLastRange(bool $byTime): void
    {
        $now = new DateTime('@' . time());
        $sevenDaysAgo = (clone $now)->modify("-7 days");
        $fiveDaysAgo = (clone $now)->modify("-5 days");

        $store = $this->getDocumentStore("t5_sharded_subscriptions");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setIncludes($byTime
                ? fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeAllTimeSeries(TimeSeriesRangeType::last(), TimeValue::ofDays(7))
                : fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeAllTimeSeries(TimeSeriesRangeType::last(), 32));
            $name = $store->subscriptions()->create(Company::class, $options);

            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setId("companies/1");
                $company->setName("HR");
                $session->store($company);
                $session->timeSeriesFor($company, "StockPrice")->append($sevenDaysAgo, 10);
                $session->timeSeriesFor($company, "StockPrice2")->append($fiveDaysAgo, 100);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $worker = $store->subscriptions()->getSubscriptionWorker($name, Company::class);

            $observed = [];
            $worker->run(function (SubscriptionBatch $batch) use ($worker, $sevenDaysAgo, $fiveDaysAgo, &$observed) {
                $session = $batch->openSession();
                try {
                    $company = $session->load(Company::class, "companies/1");
                    $observed[] = $session->advanced()->getNumberOfRequests();

                    foreach (["StockPrice" => $sevenDaysAgo, "StockPrice2" => $fiveDaysAgo] as $timeSeries => $from) {
                        $entries = $session->timeSeriesFor($company, $timeSeries)->get($from);
                        $observed[] = count($entries);
                        $observed[] = $entries[0]->getTimestamp()->getTimestamp();
                        $observed[] = $entries[0]->getValue();
                    }

                    $observed[] = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            $this->assertEquals(
                [0, 1, $sevenDaysAgo->getTimestamp(), 10, 1, $fiveDaysAgo->getTimestamp(), 100, 0],
                $observed
            );
        } finally {
            $store->close();
        }
    }

    public function testAbortWhenNoDocsLeft2(): void
    {
        $store = $this->getDocumentStore("t5_sharded_subscriptions");
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 1000; $i++) {
                    $session->store(new User());
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $name = $store->subscriptions()->create(User::class);

            $items = 0;
            $this->runUntilNoDocsLeft($store, $name, function (SubscriptionBatch $batch) use (&$items) {
                $items += $batch->getNumberOfItemsInBatch();
            });
            $this->assertEquals(1000, $items);

            $gotBatch = false;
            $this->runUntilNoDocsLeft($store, $name, function (SubscriptionBatch $batch) use (&$gotBatch) {
                if ($batch->getNumberOfItemsInBatch() > 0) {
                    $gotBatch = true;
                }
            });
            $this->assertFalse($gotBatch);
        } finally {
            $store->close();
        }
    }

    private function runUntilNoDocsLeft(DocumentStore $store, string $name, Closure $processDocuments): void
    {
        $options = new SubscriptionWorkerOptions($name);
        $options->setCloseWhenNoDocsLeft(true);
        $options->setMaxDocsPerBatch(16);
        $worker = $store->subscriptions()->getSubscriptionWorker($options, User::class);

        try {
            $worker->run($processDocuments);
            $this->fail("Expected the subscription to be closed when no documents are left");
        } catch (SubscriptionClosedException $e) {
            $this->assertTrue($e->isNoDocsLeft());
        }
    }

    private function readCountersInSubscription(Closure $includes, array $counterNames): array
    {
        $store = $this->getDocumentStore("t5_sharded_subscriptions");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setIncludes($includes);
            $name = $store->subscriptions()->create(Company::class, $options);

            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setId("companies/1");
                $company->setName("HR");
                $session->store($company);
                $session->countersFor($company)->increment("Likes", 322);
                $session->countersFor($company)->increment("Dislikes", 228);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $worker = $store->subscriptions()->getSubscriptionWorker($name, Company::class);

            $observed = [];
            $worker->run(function (SubscriptionBatch $batch) use ($worker, $counterNames, &$observed) {
                $session = $batch->openSession();
                try {
                    $company = $session->load(Company::class, "companies/1");
                    foreach ($counterNames as $counterName) {
                        $observed[$counterName] = $session->countersFor($company)->get($counterName);
                    }
                    $observed["requests"] = $session->advanced()->getNumberOfRequests();
                } finally {
                    $session->close();
                }
                $worker->close();
            });

            return $observed;
        } finally {
            $store->close();
        }
    }
}
