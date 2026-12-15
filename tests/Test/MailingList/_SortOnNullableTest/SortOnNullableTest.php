<?php

namespace tests\RavenDB\Test\MailingList\_SortOnNullableTest;

use RavenDB\Documents\Session\OrderingType;
use RavenDB\Documents\Session\QueryStatistics;
use tests\RavenDB\RemoteTestBase;

class SortOnNullableTest extends RemoteTestBase
{
    public function testSortOnNullable(): void
    {
        $store = $this->getDocumentStore("t18_sort_on_nullable");
        try {
            (new SortOnNullableEntity_Search())->execute($store);

            $session = $store->openSession();
            try {
                $session->store(SortOnNullableEntity::create("fail", null));
                $session->store(SortOnNullableEntity::create("foo", 2));
                $session->store(SortOnNullableEntity::create("boo", 1));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $stats = new QueryStatistics();
                $results = $session->advanced()->documentQuery(SortOnNullableEntity::class, SortOnNullableEntity_Search::class)
                    ->waitForNonStaleResults()
                    ->statistics($stats)
                    ->orderBy("num", OrderingType::long())
                    ->toList();

                $this->assertEquals(["fail", "boo", "foo"], array_map(fn(SortOnNullableEntity $entity) => $entity->text, $results));
                $this->assertFalse($stats->isStale(), "Index is stale.");
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
