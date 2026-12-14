<?php

namespace tests\RavenDB\Test\Issues;

use ReflectionProperty;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorker;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Issues\RavenDB_11166Test\Dog;

class RavenDB_12127Test extends RemoteTestBase
{
    public function testCanUseSubscriptionWithTcpProtocol40(): void
    {
        $store = $this->getDocumentStore("t5_12127");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Dog("Oscar", "people/1"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $options = new SubscriptionCreationOptions();
            $options->setQuery("from Dogs");
            $id = $store->subscriptions()->create($options);

            $worker = $store->subscriptions()->getSubscriptionWorker($id, Dog::class);
            (new ReflectionProperty(SubscriptionWorker::class, 'subscriptionTcpVersion'))->setValue($worker, 40);

            $names = [];
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$names) {
                foreach ($batch->getItems() as $item) {
                    $names[] = $item->getResult()->getName();
                }
                $worker->close();
            });

            $this->assertEquals(["Oscar"], $names);
        } finally {
            $store->close();
        }
    }
}
