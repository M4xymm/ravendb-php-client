<?php

namespace tests\RavenDB\Test\Issues\RavenDB_1379Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_1379Test extends RemoteTestBase
{
    public function testPagingWithoutFilters(): void
    {
        $store = $this->createStoreWithEntities("t14_1379_no_filters");
        try {
            $this->assertLazyPage($store, ["FooBar1", "FooBar11", "FooBar111", "FooBar12"], null, 0, 4);
            $this->assertLazyPage($store, ["FooBar21", "FooBar3", "FooBar5", "FooBar6"], null, 4, 4);
            $this->assertLazyPage($store, ["FooBar8"], null, 8, 4);
        } finally {
            $store->close();
        }
    }

    public function testPagingWithExcludesWithPagingInformation(): void
    {
        $store = $this->createStoreWithEntities("t14_1379_excludes");
        try {
            $this->assertLazyPage($store, ["FooBar21", "FooBar3"], null, 0, 2, "1*");
            $this->assertLazyPage($store, ["FooBar5", "FooBar6"], null, 2, 2, "1*");
            $this->assertLazyPage($store, ["FooBar8"], null, 4, 2, "1*");
        } finally {
            $store->close();
        }
    }

    public function testPagingWithMatchesWithPagingInformation(): void
    {
        $store = $this->createStoreWithEntities("t14_1379_matches");
        try {
            $this->assertLazyPage($store, ["FooBar1", "FooBar11"], "1*", 0, 2);
            $this->assertLazyPage($store, ["FooBar111"], "1*", 2, 1);
            $this->assertLazyPage($store, ["FooBar12"], "1*", 3, 10);
        } finally {
            $store->close();
        }
    }

    private function createStoreWithEntities(string $database): DocumentStoreInterface
    {
        $store = $this->getDocumentStore($database);

        $session = $store->openSession();
        try {
            $ids = ["FooBar1", "BarFoo2", "FooBar3", "FooBar11", "FooBar12", "FooBar21", "FooBar5", "BarFoo7", "FooBar111", "BarFoo6", "FooBar6", "FooBar8"];
            foreach ($ids as $id) {
                $session->store(SomeEntity::withId($id));
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }

        return $store;
    }

    private function assertLazyPage(DocumentStoreInterface $store, array $expectedIds, ?string $matches, int $start, int $pageSize, ?string $exclude = null): void
    {
        $session = $store->openSession();
        try {
            $documents = $session->advanced()->lazily()
                ->loadStartingWith(SomeEntity::class, "FooBar", $matches, $start, $pageSize, $exclude)
                ->getValue();

            $foundIds = array_map(fn(SomeEntity $entity) => $entity->id, array_values($documents->getArrayCopy()));
            sort($foundIds);
            $this->assertEquals($expectedIds, $foundIds);
        } finally {
            $session->close();
        }
    }
}
