<?php

namespace tests\RavenDB\Test\Server\Documents\OngoingTasks;

use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class PinOnGoingTaskToMentorNodeTest extends RemoteTestBase
{
    public function testCanSetPinToNodePropertySubscription(): void
    {
        $store = $this->getDocumentStore("t5_pin_to_mentor");
        try {
            $options = new SubscriptionCreationOptions();
            $options->setMentorNode("A");
            $options->setPinToMentorNode(true);
            $subscriptionName = $store->subscriptions()->create(User::class, $options);

            $state = $store->subscriptions()->getSubscriptionState($subscriptionName, $store->getDatabase());
            $this->assertTrue($state->isPinToMentorNode());
        } finally {
            $store->close();
        }
    }
}
