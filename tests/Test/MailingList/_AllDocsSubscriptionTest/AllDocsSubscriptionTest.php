<?php

namespace tests\RavenDB\Test\MailingList\_AllDocsSubscriptionTest;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use tests\RavenDB\RemoteTestBase;

class AllDocsSubscriptionTest extends RemoteTestBase
{
    private static function storeAnimals(DocumentStore $store, string $dogName, string $catName): void
    {
        $session = $store->openSession();
        try {
            $dog = new Dog();
            $dog->setName($dogName);
            $session->store($dog);

            $cat = new Cat();
            $cat->setName($catName);
            $session->store($cat);

            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    public function testCanUseAllDocsSubscription(): void
    {
        $store = $this->getDocumentStore("t4_all_docs");
        try {
            $creationOptions = new SubscriptionCreationOptions();
            $creationOptions->setName("Test");
            $creationOptions->setQuery("from @all_docs");
            $store->subscriptions()->create($creationOptions);

            self::storeAnimals($store, "Arava", "Mitzi");

            $worker = $store->subscriptions()->getSubscriptionWorker(new SubscriptionWorkerOptions("Test"), Animal::class);

            $names = [];
            $secondWaveStored = false;
            $worker->run(function (SubscriptionBatch $batch) use ($store, $worker, &$names, &$secondWaveStored) {
                foreach ($batch->getItems() as $item) {
                    if ($item->getResult()->getName() !== null) {
                        $names[] = $item->getResult()->getName();
                    }
                }

                if (count($names) >= 4) {
                    $worker->close();
                } elseif (count($names) >= 2 && !$secondWaveStored) {
                    $secondWaveStored = true;
                    self::storeAnimals($store, "Phoebe", "Puffball");
                }
            });

            sort($names);
            $this->assertEquals(["Arava", "Mitzi", "Phoebe", "Puffball"], $names);
        } finally {
            $store->close();
        }
    }
}
