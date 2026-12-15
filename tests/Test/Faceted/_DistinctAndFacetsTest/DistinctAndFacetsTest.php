<?php

namespace tests\RavenDB\Test\Faceted\_DistinctAndFacetsTest;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Queries\Facets\FacetBuilderInterface;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\RemoteTestBase;

class DistinctAndFacetsTest extends RemoteTestBase
{
    public function testDistinctResultWithFacetsShouldThrow(): void
    {
        $store = $this->getDocumentStore("t17b_distinct_facets");
        try {
            $this->setupData($store);

            $session = $store->openSession();
            try {
                $this->expectException(IllegalStateException::class);
                $this->expectExceptionMessage("Aggregation query can select only facets while it got DistinctToken token");

                $session->advanced()->documentQuery(Book::class, Books_Search::class)
                    ->whereEquals("PrimaryTag", "RavenDB")->boost(4)
                    ->orElse()
                    ->whereEquals("SecondayTag", "RavenDB")->boost(4)
                    ->distinct()
                    ->selectFields(BookResult::class, "author")
                    ->aggregateBy(function (FacetBuilderInterface $f) {
                        $f->byField("category");
                    })
                    ->execute();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function setupData(DocumentStoreInterface $store): void
    {
        (new Books_Search())->execute($store);

        $session = $store->openSession();
        try {
            $first = new Book();
            $first->author = "authors/1";
            $first->category = "Databases";
            $first->tags = [new Tag("RavenDB", true), new Tag("NoSQL", false)];
            $session->store($first);

            $second = new Book();
            $second->author = "authors/1";
            $second->category = "Databases";
            $second->tags = [new Tag("RavenDB", false), new Tag("NoSQL", true)];
            $session->store($second);

            $session->saveChanges();
        } finally {
            $session->close();
        }

        $this->waitForIndexing($store);
    }
}
