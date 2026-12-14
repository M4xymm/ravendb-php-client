<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionState;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16944Test extends RemoteTestBase
{
    private static function createSubscriptionAndGetState(DocumentStore $store, ?bool $disabled): SubscriptionState
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->setName("Ed");
            $session->store($user);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $options = new SubscriptionCreationOptions();
        $options->setName("10");
        $options->setQuery("From Users");
        if ($disabled !== null) {
            $options->setDisabled($disabled);
        }
        $store->subscriptions()->create($options, $store->getDatabase());

        $subscriptions = $store->subscriptions()->getSubscriptions(0, 10);
        return array_values(array_filter($subscriptions, fn(SubscriptionState $s) => $s->getSubscriptionName() === "10"))[0];
    }

    public function testSubscriptionIsDisabledWhenCreatedAsDisabled(): void
    {
        $store = $this->getDocumentStore("t4_16944");
        try {
            $this->assertTrue(self::createSubscriptionAndGetState($store, true)->isDisabled());
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionIsEnabledWhenCreatedWithoutPassingDisabledArg(): void
    {
        $store = $this->getDocumentStore("t4_16944");
        try {
            $this->assertFalse(self::createSubscriptionAndGetState($store, null)->isDisabled());
        } finally {
            $store->close();
        }
    }
}
