<?php

namespace tests\RavenDB\Test\Issues\RavenDB820Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB820Test extends RemoteTestBase
{
    public function testCanGetProjectionOfMixedContent(): void
    {
        $store = $this->getDocumentStore("t18_820");
        try {
            (new TestIndex())->execute($store);

            $session = $store->openSession();
            try {
                foreach (["foo", "foo2"] as $first) {
                    $foo = new Foo();
                    $foo->setFirst($first);
                    $session->store($foo);
                }
                $session->saveChanges();

                $results = $session->advanced()->documentQuery(QueryResult::class, TestIndex::class)
                    ->waitForNonStaleResults()
                    ->whereStartsWith("query", "foo")
                    ->selectFields(ActualResult::class)
                    ->toList();

                $this->assertNotEmpty($results);
                $this->assertContains($results[0]->getQuery()[0], ["foo", "foo2"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
