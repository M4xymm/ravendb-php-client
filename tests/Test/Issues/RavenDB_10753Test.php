<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10753Test extends RemoteTestBase
{
    public function testWhenPendingLazyLoadsAndNormalLoadIssuedMultiLazyLoadShouldWork(): void
    {
        $store = $this->getDocumentStore("t16_10753");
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
                $documentPromise1 = $session->advanced()->lazily()->load(User::class, $doc1->getId());
                $documentPromise2 = $session->advanced()->lazily()->load(User::class, $doc2->getId());
                $loaded3 = $session->load(User::class, $doc1->getId());

                $this->assertNotNull($documentPromise1->getValue());
                $this->assertNotNull($documentPromise2->getValue());
                $this->assertNotNull($loaded3);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
