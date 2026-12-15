<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17699Test extends RemoteTestBase
{
    public function testMultipleConditionalGetQueries(): void
    {
        $store = $this->getDocumentStore("t16_17699");
        try {
            $session = $store->openSession();
            try {
                $item = new User();
                $item->setName("Book");
                $session->store($item, "items/book");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            for ($i = 0; $i < 2; $i++) {
                $session = $store->openSession();
                try {
                    $bookLazy = $session->advanced()->lazily()->conditionalLoad(User::class, "items/book", "bad-value");
                    $session->advanced()->eagerly()->executeAllPendingLazyOperations();
                    $this->assertNotNull($bookLazy->getValue()->getEntity());
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }
}
