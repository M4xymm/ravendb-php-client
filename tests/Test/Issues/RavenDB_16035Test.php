<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16035Test extends RemoteTestBase
{
    public function testCanMixLazyAndAggressiveCaching(): void
    {
        $store = $this->getDocumentStore("t17b_16035");
        try {
            $clearCache = false;
            $requestExecutor = $store->getRequestExecutor();
            $requestExecutor->addOnSucceedRequestListener(function () use (&$clearCache, $requestExecutor) {
                if ($clearCache) {
                    $requestExecutor->getCache()->clear();
                }
            });

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Arava");
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertLazyQueries($session);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $clearCache = true;
                $this->assertLazyQueries($session);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function assertLazyQueries(DocumentSessionInterface $session): void
    {
        $l1 = $session->query(User::class)->whereEquals("name", "Arava")->lazily();
        $l2 = $session->query(User::class)->whereEquals("name", "Phoebe")->lazily();
        $l3 = $session->query(User::class)->whereNotEquals("name", null)->countLazily();

        $this->assertNotEmpty($l1->getValue());
        $this->assertEmpty($l2->getValue());
        $this->assertEquals(1, $l3->getValue());
    }
}
