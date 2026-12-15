<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4708Test;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentQueryInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4708Test extends RemoteTestBase
{
    public function testCanUseFirstSyncNonSharded(): void
    {
        $store = $this->setupStore("t17a_4708_first");
        try {
            $session = $store->openSession();
            try {
                $this->assertNotNull(self::query($session, "Google")->first());

                try {
                    self::query($session, "NoSuch")->first();
                    $this->fail("Expected IllegalStateException");
                } catch (IllegalStateException) {
                }

                $this->assertNotNull(self::query($session, "Google")->firstOrDefault());
                $this->assertNull(self::query($session, "NoSuch")->firstOrDefault());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanUseSingleSyncNonSharded(): void
    {
        $store = $this->setupStore("t17a_4708_single");
        try {
            $session = $store->openSession();
            try {
                $this->assertNotNull(self::query($session, "Google")->single());

                try {
                    self::query($session)->single();
                    $this->fail("Expected IllegalStateException");
                } catch (IllegalStateException) {
                }

                $this->assertNull(self::query($session, "NoSuch")->singleOrDefault());
                $this->assertNotNull(self::query($session, "Google")->singleOrDefault());

                try {
                    self::query($session)->singleOrDefault();
                    $this->fail("Expected IllegalStateException");
                } catch (IllegalStateException) {
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanUseCountSyncNonSharded(): void
    {
        $store = $this->setupStore("t17a_4708_count");
        try {
            $session = $store->openSession();
            try {
                $this->assertEquals(0, self::query($session, "NoSuch")->count());
                $this->assertEquals(1, self::query($session, "Google")->count());
                $this->assertEquals(2, self::query($session)->count());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(0, self::query($session, "NoSuch")->countLazily()->getValue());
                $this->assertEquals(1, self::query($session, "Google")->countLazily()->getValue());
                $this->assertEquals(2, self::query($session)->countLazily()->getValue());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanUseLazilySyncNonSharded(): void
    {
        $store = $this->setupStore("t17a_4708_lazily");
        try {
            $session = $store->openSession();
            try {
                $this->assertCount(0, self::query($session, "NoSuch")->lazily()->getValue());
                $this->assertCount(1, self::query($session, "Google")->lazily()->getValue());
                $this->assertCount(2, self::query($session)->lazily()->getValue());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function query(DocumentSessionInterface $session, ?string $name = null): DocumentQueryInterface
    {
        $query = $session->advanced()->documentQuery(Profile::class, ProfileByName::class);

        return $name === null ? $query : $query->whereLucene("name", $name);
    }

    private function setupStore(string $database): DocumentStoreInterface
    {
        $store = $this->getDocumentStore($database);
        (new ProfileByName())->execute($store);

        $session = $store->openSession();
        try {
            foreach (["Google" => "Shard1", "HibernatingRhinos" => "Shard2"] as $name => $location) {
                $profile = new Profile();
                $profile->setName($name);
                $profile->setLocation($location);
                $session->store($profile);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $this->waitForIndexing($store);

        return $store;
    }
}
