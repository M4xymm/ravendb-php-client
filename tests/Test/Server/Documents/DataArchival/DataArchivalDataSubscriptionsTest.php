<?php

namespace tests\RavenDB\Test\Server\Documents\DataArchival;

use RavenDB\Documents\DataArchival\ArchivedDataProcessingBehavior;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\GetOngoingTaskInfoOperation;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskSubscription;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskType;
use RavenDB\Documents\Operations\OngoingTasks\ToggleOngoingTaskStateOperation;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\RemoteTestBase;

class DataArchivalDataSubscriptionsTest extends RemoteTestBase
{
    public function testArchivedDocumentsDataSubscriptionBehaviorWillBeTheSameAfterRestart(): void
    {
        $store = $this->getDocumentStore("t5_archival_subscriptions");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setQuery("from Companies");
            $options->setName("Created");
            $options->setArchivedDataProcessingBehavior(ArchivedDataProcessingBehavior::archivedOnly());
            $subscriptionName = $store->subscriptions()->create($options);

            $ongoingTask = self::getSubscriptionTask($store, $subscriptionName);
            $this->assertFalse($ongoingTask->isDisabled());

            $store->maintenance()->send(new ToggleOngoingTaskStateOperation($ongoingTask->getTaskId(), OngoingTaskType::subscription(), true));
            $this->assertTrue(self::getSubscriptionTask($store, $subscriptionName)->isDisabled());

            $store->subscriptions()->enable("Created");
            $this->assertFalse(self::getSubscriptionTask($store, $subscriptionName)->isDisabled());

            $this->assertTrue($store->subscriptions()->getSubscriptionState("Created")->getArchivedDataProcessingBehavior()->isArchivedOnly());
        } finally {
            $store->close();
        }
    }

    private static function getSubscriptionTask(DocumentStore $store, string $subscriptionName): OngoingTaskSubscription
    {
        return $store->maintenance()->send(new GetOngoingTaskInfoOperation($subscriptionName, OngoingTaskType::subscription()));
    }
}
