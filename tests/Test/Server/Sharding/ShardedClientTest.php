<?php

namespace tests\RavenDB\Test\Server\Sharding;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Indexes\IndexingStatus;
use RavenDB\Documents\Operations\DatabaseStatistics;
use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\Documents\Operations\Indexes\GetIndexingStatusOperation;
use RavenDB\Documents\Session\Querying\Sharding\QueryShardedContextBuilderInterface;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\DatabaseTopology;
use RavenDB\ServerWide\Sharding\PrefixedShardingSetting;
use RavenDB\ServerWide\Sharding\ShardingConfiguration;
use RavenDB\Utils\ClientShardHelper;
use tests\RavenDB\Documents\Operations\Indexes\IndexOperationsTest\UsersIndex;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\Infrastructure\Entity\Order;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class ShardedClientTest extends RemoteTestBase
{
    private array $prefixed = [];

    protected function customizeDbRecord(DatabaseRecord &$dbRecord): void
    {
        $sharding = new ShardingConfiguration();
        $sharding->setShards([0 => new DatabaseTopology(), 1 => new DatabaseTopology(), 2 => new DatabaseTopology()]);
        $sharding->setPrefixed($this->prefixed);
        $dbRecord->setSharding($sharding);
    }

    private function shardedStore(array $prefixes = []): DocumentStoreInterface
    {
        $this->prefixed = [];
        foreach ($prefixes as $prefix => $shards) {
            $setting = new PrefixedShardingSetting($prefix);
            $setting->setShards($shards);
            $this->prefixed[] = $setting;
        }

        return $this->getDocumentStore("t13_sharded");
    }

    private static function skipIfPrefixedShardContextIsNotSupported(): void
    {
        if (!TestRunGuard::isServerVersionAtLeast(7, 1)) {
            self::markTestSkipped("Querying by shard prefix requires RavenDB 7.1 or later");
        }
    }

    private static function storeUsers(DocumentStoreInterface $store, array $ids): void
    {
        $session = $store->openSession();
        try {
            foreach ($ids as $id) {
                $session->store(new User(), $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function ids(array $entities): array
    {
        return array_map(fn($entity) => $entity->getId(), $entities);
    }

    public function testPrefixedShardingCanQueryWithSpecifiedShardContext(): void
    {
        $store = $this->shardedStore(["users/us/" => [0], "users/eu/" => [1], "users/asia/" => [2]]);
        try {
            self::storeUsers($store, ["users/us/1", "users/us/2", "users/us/3", "users/eu/1", "users/eu/2", "users/asia/1"]);

            $session = $store->openSession();
            try {
                $results = $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/us/1"))
                    ->toList();
                $this->assertCount(3, $results);

                $results2 = self::ids($session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentIds(["users/us/1", "users/eu/1"]))
                    ->toList());
                $this->assertCount(5, $results2);
                foreach (["users/us/1", "users/us/2", "users/us/3", "users/eu/1", "users/eu/2"] as $id) {
                    $this->assertContains($id, $results2);
                }

                $results3 = $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/asia/"))
                    ->toList();
                $this->assertCount(1, $results3);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertCount(3, $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/us/1"))
                    ->toList());

                $this->assertCount(5, $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentIds(["users/us/1", "users/eu/2"]))
                    ->toList());

                $this->assertCount(1, $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/asia/1"))
                    ->toList());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanQueryByPrefix(): void
    {
        self::skipIfPrefixedShardContextIsNotSupported();

        $store = $this->shardedStore(["users/us/" => [0], "users/eu/" => [1], "users/asia/" => [2]]);
        try {
            self::storeUsers($store, ["users/us/1", "users/us/2", "users/us/3", "users/eu/1", "users/eu/2", "users/asia/1", "users/asia/2", "users/asia/3", "users/asia/4"]);

            $session = $store->openSession();
            try {
                $this->assertCount(3, $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix("users/us/"))
                    ->toList());

                $this->assertCount(2, $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix("users/eu/"))
                    ->toList());

                $this->assertCount(4, $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/asia/"))
                    ->toList());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                foreach (["users/us/" => 3, "users/eu/" => 2, "users/asia/" => 4] as $prefix => $expected) {
                    $this->assertCount($expected, $session->advanced()->documentQuery(User::class)
                        ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix($prefix))
                        ->toList());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanQueryByPrefixWithPrefixedDocsSpreadAcrossMultipleShards(): void
    {
        self::skipIfPrefixedShardContextIsNotSupported();

        $store = $this->shardedStore(["orders/" => [0, 1], "products/" => [1], "companies/" => [2]]);
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 100; $i++) {
                    $session->store(new Order(), "orders/" . $i);
                }
                $session->store(new Product(), "products/1");
                $session->store(new Product(), "products/2");
                $session->store(new Company(), "companies/1");
                $session->store(new User(), "users/ayende");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertCount(100, $session->query(Order::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix("orders/"))
                    ->toList());

                $this->assertCount(2, $session->query(Product::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix("Products/"))
                    ->toList());

                $this->assertCount(1, $session->query(Company::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("COMPANIES/"))
                    ->toList());
            } finally {
                $session->close();
            }

            $session = $store->openSession(ClientShardHelper::toShardName($store->getDatabase(), 1));
            try {
                $numOfOrdersInShard1 = $session->query(Order::class)->count();
                $this->assertGreaterThan(0, $numOfOrdersInShard1);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertCount($numOfOrdersInShard1, $session->query(Order::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefix("products/"))
                    ->toList());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanQueryByMultiplePrefixes(): void
    {
        self::skipIfPrefixedShardContextIsNotSupported();

        $store = $this->shardedStore(["users/asia/" => [0], "users/eu/" => [1], "users/us/" => [2]]);
        try {
            self::storeUsers($store, ["users/us/1", "users/us/2", "users/us/3", "users/eu/1", "users/eu/2", "users/asia/1", "users/asia/2", "users/asia/3", "users/asia/4"]);

            $expected = ["users/eu/1", "users/eu/2", "users/us/1", "users/us/2", "users/us/3"];

            $session = $store->openSession();
            try {
                $this->assertEquals($expected, self::ids($session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefixes(["users/us/", "users/eu/"]))
                    ->orderBy("id()")
                    ->toList()));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals($expected, self::ids($session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byPrefixes(["users/us/", "users/eu/"]))
                    ->orderBy("id()")
                    ->toList()));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanSpecifyShardContext(): void
    {
        $store = $this->shardedStore();
        try {
            $session = $store->openSession();
            try {
                foreach (["users/1" => "Joe", "users/2" => "Doe", "users/3" => "James"] as $id => $name) {
                    $user = new User();
                    $user->setName($name);
                    $session->store($user, $id);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/1"))
                    ->whereEquals("name", "Joe")
                    ->toList();
                $this->assertCount(1, $results);
                $this->assertEquals("Joe", $results[0]->getName());

                $results2 = $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentIds(["users/2", "users/3"]))
                    ->whereEquals("name", "Doe")
                    ->orElse()
                    ->whereEquals("name", "James")
                    ->selectFields(null, "name")
                    ->toList();
                $this->assertCount(2, $results2);
                $this->assertContains("Doe", $results2);
                $this->assertContains("James", $results2);

                $this->assertCount(0, $session->query(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/2"))
                    ->whereEquals("name", "Joe")
                    ->toList());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/1"))
                    ->whereEquals("name", "Joe")
                    ->toList();
                $this->assertCount(1, $results);
                $this->assertEquals("Joe", $results[0]->getName());

                $results2 = $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentIds(["users/2", "users/3"]))
                    ->whereEquals("name", "Doe")
                    ->orElse()
                    ->whereEquals("name", "James")
                    ->selectFields(null, "name")
                    ->toList();
                $this->assertCount(2, $results2);
                $this->assertContains("Doe", $results2);
                $this->assertContains("James", $results2);

                $this->assertCount(0, $session->advanced()->documentQuery(User::class)
                    ->shardContext(fn(QueryShardedContextBuilderInterface $s) => $s->byDocumentId("users/2"))
                    ->whereEquals("name", "Joe")
                    ->toList());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanStoreWithoutId(): void
    {
        $store = $this->shardedStore();
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Aviv");
                $session->store($user);

                $id = $user->getId();
                $this->assertNotNull($id);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Aviv", $session->load(User::class, $id)->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanGetIndexesStatus(): void
    {
        $store = $this->shardedStore();
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 10; $i++) {
                    $user = new User();
                    $user->setName("Raven-" . $i);
                    $session->store($user, "Raven/" . $i);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            (new UsersIndex())->execute($store);

            /** @var IndexingStatus $indexStats */
            $indexStats = $store->maintenance()->forNode("A")->forShard(0)->send(new GetIndexingStatusOperation());
            $this->assertNotNull($indexStats);
            $this->assertTrue($indexStats->getStatus()->isRunning());
            $this->assertCount(1, $indexStats->getIndexes());
            $this->assertEquals("UsersIndex", $indexStats->getIndexes()[0]->getName());
        } finally {
            $store->close();
        }
    }

    public function testCanGetStatistics(): void
    {
        $store = $this->shardedStore();
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 20; $i++) {
                    $session->store(new User());
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $total = 0;
            for ($shard = 0; $shard < 3; $shard++) {
                /** @var DatabaseStatistics $statistics */
                $statistics = $store->maintenance()->forNode("A")->forShard($shard)->send(new GetStatisticsOperation());
                $this->assertNotNull($statistics);
                $this->assertNotEquals(0, $statistics->getCountOfDocuments());
                $total += $statistics->getCountOfDocuments();
            }

            $this->assertEquals(20 + 1, $total);
        } finally {
            $store->close();
        }
    }

    public function testShouldPutDocumentsToTheSameShard(): void
    {
        $store = $this->shardedStore();
        try {
            $companyId = "Companies/1";
            $orderId = 'orders/1$' . $companyId;

            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("Acme Inc.");
                $session->store($company, $companyId);

                $order = new Order();
                $order->setId($orderId);
                $order->setCompany($companyId);
                $session->store($order);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $order = $session->load(Order::class, $orderId, fn($b) => $b->includeDocuments("company"));
                $this->assertNotNull($order);
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
                $this->assertTrue($session->advanced()->isLoaded($companyId));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
