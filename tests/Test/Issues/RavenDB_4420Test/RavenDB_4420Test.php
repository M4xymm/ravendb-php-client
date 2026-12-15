<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4420Test;

use RavenDB\Documents\DocumentStore;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4420Test extends RemoteTestBase
{
    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setSaveEnumsAsIntegers(true);
    }

    public function testCanQueryProperlyWhenSaveEnumAsIntegerIsSetToTrue(): void
    {
        $store = $this->getDocumentStore("t18_4420");
        try {
            $store->executeIndex(new MyIndex());

            $session = $store->openSession();
            try {
                $session->store(MyDocument::create(MyEnum::Value1));
                $session->store(MyDocument::create(MyEnum::Value2));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $values = [MyEnum::Value1, MyEnum::Value2];

                $whereInQuery = $session->advanced()->documentQuery(MyDocument::class, MyIndex::class)
                    ->whereIn("myProperty", $values);
                $whereInIndexQuery = $whereInQuery->getIndexQuery();

                $this->assertEquals('from index \'MyIndex\' where myProperty in ($p0)', $whereInIndexQuery->getQuery());
                $this->assertEquals([0, 1], $whereInIndexQuery->getQueryParameters()["p0"]->getArrayCopy());
                $this->assertCount(2, $whereInQuery->toList());

                $whereQuery = $session->advanced()->documentQuery(MyDocument::class, MyIndex::class)
                    ->whereEquals("myProperty", MyEnum::Value1);
                $whereIndexQuery = $whereQuery->getIndexQuery();

                $this->assertEquals('from index \'MyIndex\' where myProperty = $p0', $whereIndexQuery->getQuery());
                $this->assertSame(0, $whereIndexQuery->getQueryParameters()["p0"]);

                $results = $whereQuery->toList();
                $this->assertCount(1, $results);
                $this->assertSame(MyEnum::Value1, $results[0]->myProperty);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
