<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Session\AfterConversionToEntityEventArgs;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17154Test extends RemoteTestBase
{
    public function testInvokeOnAfterConversionToEntityAfterTrackingEntityInSession(): void
    {
        $listenerOneCalled = 0;
        $listenerOneDocExists = 0;
        $listenerTwoCalled = 0;
        $listenerTwoDocExists = 0;

        $store = $this->getDocumentStore("t16_17154");
        try {
            $store->addAfterConversionToEntityListener(
                function ($sender, AfterConversionToEntityEventArgs $args) use (&$listenerOneCalled, &$listenerOneDocExists) {
                    $listenerOneCalled++;
                    if ($args->getSession()->getMetadataFor($args->getEntity()) != null) {
                        $listenerOneDocExists++;
                    }
                }
            );

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("bob");
                $session->store($user, "bob");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $listenerTwo = function ($sender, AfterConversionToEntityEventArgs $args) use (&$listenerTwoCalled, &$listenerTwoDocExists) {
                $listenerTwoCalled++;
                if ($args->getSession()->getMetadataFor($args->getEntity()) != null) {
                    $listenerTwoDocExists++;
                }
            };

            for ($i = 0; $i < 2; $i++) {
                $session = $store->openSession();
                try {
                    $session->advanced()->addAfterConversionToEntityListener($listenerTwo);

                    $entity = $session->load(User::class, "bob");
                    $this->assertEquals("bob", $entity->getId());
                } finally {
                    $session->close();
                }
            }

            $this->assertEquals(2, $listenerOneCalled);
            $this->assertEquals(2, $listenerTwoCalled);
            $this->assertEquals(2, $listenerOneDocExists);
            $this->assertEquals(2, $listenerTwoDocExists);
        } finally {
            $store->close();
        }
    }
}
