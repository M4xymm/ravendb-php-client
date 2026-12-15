<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17708Test;

use Closure;
use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Queries\QueryData;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17708Test extends RemoteTestBase
{
    private ?Closure $findProjectedPropertyNameForIndex = null;

    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setFindProjectedPropertyNameForIndex($this->findProjectedPropertyNameForIndex);
    }

    public function testProjectionOnStoredFieldsInIndexWithMixedPropertyProjection(): void
    {
        $this->findProjectedPropertyNameForIndex = fn(?string $indexedClass, ?string $indexName, string $path, string $prop) => $prop === "details.value"
            ? $path . $prop
            : DocumentConventions::defaultFindPropertyNameForIndex($indexedClass, $indexName, $path, $prop);

        $store = $this->getDocumentStore("qgap_17708_mixed");
        try {
            $this->storeEntity($store, new MyEntityIndexWithStore());

            $session = $store->openSession();
            try {
                $fromCollection = $this->project($session->query(MyEntity::class));
                $this->assertCount(1, $fromCollection);
                $this->assertEquals("Test Description", $fromCollection[0]->details_description);
                $this->assertEquals(100, $fromCollection[0]->details_value);

                $fromIndex = $this->project($session->query(MyEntity::class, MyEntityIndexWithStore::class));
                $this->assertCount(1, $fromIndex);
                $this->assertEquals("Testabc", $fromIndex[0]->details_description);
                $this->assertEquals(100, $fromIndex[0]->details_value);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testProjectionOnStoredFieldsInIndexWithPropertyProjection(): void
    {
        $this->findProjectedPropertyNameForIndex = DocumentConventions::defaultFindPropertyNameForIndex(...);

        $store = $this->getDocumentStore("qgap_17708_default");
        try {
            $this->storeEntity($store, new MyEntityIndexWithStore());

            $session = $store->openSession();
            try {
                $results = $this->project($session->query(MyEntity::class, MyEntityIndexWithStore::class));

                $this->assertCount(1, $results);
                $this->assertEquals("Testabc", $results[0]->details_description);
                $this->assertEquals(2237, $results[0]->details_value);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testProjectionOnNonStoredFieldsInIndex(): void
    {
        $store = $this->getDocumentStore("qgap_17708_non_stored");
        try {
            $this->storeEntity($store, new MyEntityIndexWithoutStore());

            $session = $store->openSession();
            try {
                $results = $this->project($session->query(MyEntity::class, MyEntityIndexWithoutStore::class), ["details_description", "details_value"]);

                $this->assertCount(1, $results);
                $this->assertNull($results[0]->details_description);
                $this->assertEquals(0, $results[0]->details_value);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeEntity(DocumentStoreInterface $store, $index): void
    {
        $index->execute($store);

        $session = $store->openSession();
        try {
            $entity = new MyEntity();
            $entity->id = "myEntity/1";
            $entity->name = "Test";
            $entity->details->description = "Test Description";
            $entity->details->value = 100;
            $session->store($entity);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $this->waitForIndexing($store);
    }

    private function project($query, array $detailFields = ["details.description", "details.value"]): array
    {
        $fields = array_merge(["id", "name"], $detailFields);
        $projections = ["id", "name", "details_description", "details_value"];

        return $query->selectFields(MyEntityDto::class, new QueryData($fields, $projections))->toList();
    }
}
