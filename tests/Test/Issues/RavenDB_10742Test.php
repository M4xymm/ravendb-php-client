<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10742Test extends RemoteTestBase
{
    public function testWhenSessionAlreadyHasLazyLoadTargetEntitiesLoadedMultiLazyLoadShouldWork(): void
    {
        $store = $this->getDocumentStore("t16_10742");
        try {
            $doc1 = new User();
            $doc1->setName("document 1");
            $doc2 = new User();
            $doc2->setName("document 2");

            $session = $store->openSession();
            try {
                $session->store($doc1);
                $session->store($doc2);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(User::class, $doc1->getId());

                $documentPromise1 = $session->advanced()->lazily()->load(User::class, $doc2->getId());
                $documentPromise2 = $session->advanced()->lazily()->load(User::class, [$doc1->getId()]);

                $loaded1 = $documentPromise1->getValue();
                $loaded2 = $documentPromise2->getValue();

                $this->assertNotNull($loaded1);
                $this->assertNotNull($loaded2);
                $this->assertCount(1, $loaded2);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
