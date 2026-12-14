<?php

namespace tests\RavenDB\Test\MailingList\_AsyncTest;

use tests\RavenDB\RemoteTestBase;

class AsyncTest extends RemoteTestBase
{
    public function testSyncQuery(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $results = $session->query(Dummy::class)->toList();
                $this->assertCount(0, $results);

                $results = $session->query(Dummy::class)->toList();
                $this->assertCount(0, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testQueryWithWhereClause(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $dummy = new Dummy();
                $dummy->setName("oren");
                $session->store($dummy);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->query(Dummy::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("name", "oren")
                    ->toList();

                $this->assertCount(1, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadNonExistent(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $this->assertNull($session->load(Dummy::class, "dummies/-1337"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoad(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Dummy());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            for ($i = 0; $i < 2; $i++) {
                $session = $store->openSession();
                try {
                    $session->load(Dummy::class, "dummies/1-A");
                    $this->assertEquals(1, $store->getRequestExecutor()->getCache()->getNumberOfItems());
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }
}
