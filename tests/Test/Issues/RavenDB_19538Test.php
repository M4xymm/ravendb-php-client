<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Type\Duration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19538Test extends RemoteTestBase
{
    public function testCanModifyMetadataInSubscriptionBatch(): void
    {
        $store = $this->getDocumentStore("t5_19538");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setQuery("from Users where count > 0");
            $name = $store->subscriptions()->create($options);

            $workerOptions = new SubscriptionWorkerOptions($name);
            $workerOptions->setTimeToWaitBeforeConnectionRetry(Duration::ofSeconds(1));
            $workerOptions->setMaxDocsPerBatch(2);
            $worker = $store->subscriptions()->getSubscriptionWorker($workerOptions, User::class);

            $session = $store->openSession();
            try {
                for ($i = 0; $i < 2; $i++) {
                    $user = new User();
                    $user->setCount(1);
                    $session->store($user, "Users/" . $i);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $date1 = (new DateTime("+1 hour"))->format(DATE_ATOM);
            $date2 = (new DateTime("+2 hours"))->format(DATE_ATOM);

            $modified = 0;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, $date1, $date2, &$modified) {
                $session = $batch->openSession();
                try {
                    foreach ($batch->getItems() as $item) {
                        $metadata = $session->advanced()->getMetadataFor($item->getResult());
                        if (!$metadata->containsKey("Test1")) {
                            $metadata->put("Test1", $date1);
                            $item->getMetadata()->put("Test2", $date2);
                            $modified++;
                        }
                    }

                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                if ($modified >= 2) {
                    $worker->close();
                }
            });

            $this->assertEquals(2, $modified);

            for ($i = 0; $i < 2; $i++) {
                $session = $store->openSession();
                try {
                    $user = $session->load(User::class, "Users/" . $i);
                    $metadata = $session->advanced()->getMetadataFor($user);
                    $this->assertEquals($date1, $metadata->get("Test1"));
                    $this->assertEquals($date2, $metadata->get("Test2"));
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }
}
