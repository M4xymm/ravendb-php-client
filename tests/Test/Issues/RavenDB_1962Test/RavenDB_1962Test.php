<?php

namespace tests\RavenDB\Test\Issues\RavenDB_1962Test;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;
use RavenDB\Documents\Session\DocumentSessionInterface;

class RavenDB_1962Test extends RemoteTestBase
{
    public function testCanExecuteLazyQueriesInAsyncSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                for ($i = 1; $i <= 5; $i++) {
                    $user = new User();
                    $user->setName("Test User #" . $i);
                    $session->store($user, "users/" . $i);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $q1 = $session->query(User::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("name", "Test User #1")
                    ->lazily();

                $q2 = $session->query(User::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("name", "Test User #3")
                    ->lazily();

                $requestTimes = $session->advanced()->eagerly()->executeAllPendingLazyOperations();
                $this->assertNotNull($requestTimes->getTotalClientDuration());
                $this->assertNotNull($requestTimes->getTotalServerDuration());
                $this->assertCount(2, $requestTimes->getDurationBreakdown());

                $this->assertCount(1, $q1->getValue());
                $this->assertCount(1, $q2->getValue());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanExecuteLazyLoadsInAsyncSession(): void
    {
        $store = $this->getDocumentStore("t15_1962");
        try {
            $session = $store->openSession();
            try {
                self::storeUsers($session);

                $lazyUsers = self::lazyLoadUsers($session);
                foreach ($lazyUsers as $i => $lazy) {
                    $this->assertEquals("Test User #" . ($i + 1), $lazy->getValue()->getName());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanExecuteLazyLoadsInAsyncSessionCheckSingleCall(): void
    {
        $store = $this->getDocumentStore("t15_1962");
        try {
            $session = $store->openSession();
            try {
                self::storeUsers($session);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                self::lazyLoadUsers($session);

                $requestTimes = $session->advanced()->eagerly()->executeAllPendingLazyOperations();
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
                $this->assertNotNull($requestTimes->getTotalClientDuration());
                $this->assertNotNull($requestTimes->getTotalServerDuration());
                $this->assertCount(5, $requestTimes->getDurationBreakdown());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function storeUsers(DocumentSessionInterface $session): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $user = new User();
            $user->setName("Test User #" . $i);
            $session->store($user, "users/" . $i);
        }
        $session->saveChanges();
    }

    private static function lazyLoadUsers(DocumentSessionInterface $session): array
    {
        $lazyUsers = [];
        for ($i = 1; $i <= 5; $i++) {
            $lazyUsers[] = $session->advanced()->lazily()->load(User::class, "users/" . $i);
        }
        return $lazyUsers;
    }
}
