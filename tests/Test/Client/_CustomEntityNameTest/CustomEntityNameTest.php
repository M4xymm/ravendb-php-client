<?php

namespace tests\RavenDB\Test\Client\_CustomEntityNameTest;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Queries\Query;
use RavenDB\Documents\Session\Loaders\SubscriptionIncludeBuilderInterface;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Type\Duration;
use tests\RavenDB\RemoteTestBase;

class CustomEntityNameTest extends RemoteTestBase
{
    private $c = '';

    private static function getChars(): array
    {
        return [ 'a', '-', '\'', '"', '\\', "\x08", "\f", "\n", "\r", "\t" ];
    }

    private static function getCharactersToTestWithSpecial(): array
    {
        $basicChars = self::getChars();
        $specialChars = [ 'Ā', 'Ȁ', 'Ѐ', 'Ԁ', '؀', '܀', 'ऀ', 'ਅ', 'ଈ', 'అ', 'ഊ', 'ข', 'ဉ', 'ᄍ', 'ሎ', 'ጇ', 'ᐌ', 'ᔎ', 'ᘀ', 'ᜩ', 'ᢹ', 'ᥤ', 'ᨇ' ];
        return array_merge($basicChars, $specialChars);
    }

    public function testFindCollectionName(): void
    {
        foreach (self::getCharactersToTestWithSpecial() as $c) {
            $this->_testWhenCollectionAndIdContainSpecialChars($c);
        }
    }

    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setFindCollectionName(function($className) {
            return "Test" . $this->c . DocumentConventions::defaultGetCollectionName($className);
        });
    }

    private function _testWhenCollectionAndIdContainSpecialChars(string $c): void {
        $this->c = $c;

        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $car = new Car();
                $car->setManufacturer("BMW");
                $session->store($car);
                $user = new User();
                $user->setCarId($car->getId());
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $findCollectionName = $store->getConventions()->getFindCollectionName();
                $results = $session->query(User::class, Query::collection($findCollectionName(User::class)))
                        ->toList();
                $this->assertCount(1, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testFindCollectionNameWhenSubscribeToApiChanges(): void
    {
        foreach (self::getChars() as $c) {
            $this->c = $c;
            $store = $this->getDocumentStore("session_core");
            try {
                $changes = $store->changes();
                try {
                    $changes->ensureConnectedNow();
                    $received = 0;
                    $observable = $changes->forDocumentsInCollection(User::class);
                    $observable->subscribe(function () use (&$received) {
                        $received++;
                    });
                    $observable->ensureSubscribedNow();

                    $session = $store->openSession();
                    try {
                        $session->store(new User());
                        $session->saveChanges();
                    } finally {
                        $session->close();
                    }

                    $this->assertTrue($changes->processChanges(Duration::ofSeconds(15), function () use (&$received) {
                        return $received > 0;
                    }));
                } finally {
                    $changes->close();
                }
            } finally {
                $store->close();
            }
        }
    }

    public function testFindCollectionNameWhenLoadWithInclude(): void
    {
        foreach (self::getChars() as $c) {
            $this->c = $c;
            $store = $this->getDocumentStore("session_core");
            try {
                $user = new User();
                $session = $store->openSession();
                try {
                    $car = new Car();
                    $car->setManufacturer("BMW");
                    $session->store($car);
                    $user->setCarId($car->getId());
                    $session->store($user);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $session = $store->openSession();
                try {
                    $loadedUser = $session->include("carId")->load(User::class, $user->getId());
                    $this->assertNotNull($loadedUser);
                    $this->assertTrue(
                        $session->advanced()->isLoaded($user->getCarId()),
                        "Included data should be loaded"
                    );
                } finally {
                    $session->close();
                }
            } finally {
                $store->close();
            }
        }
    }

    public function testFindCollectionNameWhenSubscribeWithInclude(): void
    {
        foreach (self::getChars() as $c) {
            $this->c = $c;
            $store = $this->getDocumentStore("t4_entity_name");
            try {
                $session = $store->openSession();
                try {
                    $car = new Car();
                    $car->setManufacturer("BMW");
                    $session->store($car);
                    $user = new User();
                    $user->setCarId($car->getId());
                    $session->store($user);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $options = new SubscriptionCreationOptions();
                $options->setIncludes(fn(SubscriptionIncludeBuilderInterface $builder) => $builder->includeDocuments("carId"));
                $name = $store->subscriptions()->create(User::class, $options);

                $worker = $store->subscriptions()->getSubscriptionWorker($name, User::class);
                $requests = null;
                $worker->run(function (SubscriptionBatch $batch) use ($worker, &$requests) {
                    $this->assertNotEmpty($batch->getItems());
                    $session = $batch->openSession();
                    try {
                        foreach ($batch->getItems() as $item) {
                            $session->load(Car::class, $item->getResult()->getCarId());
                        }
                        $requests = $session->advanced()->getNumberOfRequests();
                    } finally {
                        $session->close();
                    }
                    $worker->close();
                });

                $this->assertSame(0, $requests);
            } finally {
                $store->close();
            }
        }
    }

    public function testFindCollectionNameWhenQuery(): void
    {
        foreach (self::getChars() as $c) {
            $this->c = $c;
            $store = $this->getDocumentStore("t17b_custom_entity_name");
            try {
                $session = $store->openSession();
                try {
                    $car = new Car();
                    $car->setManufacturer("BMW");
                    $session->store($car);
                    $user = new User();
                    $user->setCarId($car->getId());
                    $session->store($user);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $session = $store->openSession();
                try {
                    $this->assertCount(1, $session->query(User::class)->toList());
                } finally {
                    $session->close();
                }

                $session = $store->openSession();
                try {
                    $this->assertCount(1, $session->advanced()->documentQuery(User::class)->toList());
                } finally {
                    $session->close();
                }
            } finally {
                $store->close();
            }
        }
    }
}
