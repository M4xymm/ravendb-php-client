<?php

namespace tests\RavenDB\Test\Bugs\_DistinctTest;

use RavenDB\Constants\DocumentsIndexingFields;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Indexes\FieldStorage;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Indexes\IndexFieldOptions;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use RavenDB\Documents\Queries\Query;
use RavenDB\Documents\Session\QueryStatistics;
use tests\RavenDB\RemoteTestBase;

class DistinctTest extends RemoteTestBase
{
    public function testCanQueryForDistinctItemsUsingLinq(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->createData($store);

            $session = $store->openSession();
            try {
                /** @var NameProjection[] $objects */
                $objects = $session->query(User::class, Query::index("test"))
                    ->waitForNonStaleResults()
                    ->selectFields(NameProjection::class, "name")
                    ->orderBy("name")
                    ->distinct()
                    ->toList();

                $this->assertCount(2, $objects);
                $this->assertEquals("ayende", $objects[0]->getName());
                $this->assertEquals("rahien", $objects[1]->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanQueryForDistinctItemsUsingLinqWithPaging(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->createData($store);

            $session = $store->openSession();
            try {
                /** @var NameProjection[] $objects */
                $objects = $session->query(User::class, Query::index("test"))
                    ->waitForNonStaleResults()
                    ->orderBy("name")
                    ->selectFields(NameProjection::class, "name")
                    ->distinct()
                    ->orderBy("name")
                    ->skip(1)
                    ->toList();

                $this->assertCount(1, $objects);
                $this->assertEquals("rahien", $objects[0]->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanQueryForDistinctItemsAndProperlyPage(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->createData($store);

            $session = $store->openSession();
            try {
                $objects = $session->advanced()->documentQuery(User::class, "test")
                    ->waitForNonStaleResults()
                    ->orderBy("name")
                    ->skip(1)
                    ->orderBy("name")
                    ->selectFields(null, "name")
                    ->distinct()
                    ->toList();

                $this->assertCount(1, $objects);
                $this->assertEquals("rahien", $objects[0]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function createData(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            foreach (["doc/1" => "ayende", "doc/2" => "ayende", "doc/3" => "rahien"] as $id => $name) {
                $user = new User();
                $user->setName($name);
                $session->store($user, $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $nameOptions = new IndexFieldOptions();
        $nameOptions->setStorage(FieldStorage::yes());

        $index = new IndexDefinition();
        $index->setName("test");
        $index->setMaps(["from doc in docs select new { doc.name }"]);
        $index->setFields(["name" => $nameOptions]);

        $store->maintenance()->send(new PutIndexesOperation($index));
    }

    public function testIncludeWithDistinct(): void
    {
        $store = $this->getDocumentStore("t17b_distinct");
        try {
            (new CustomersIndex())->execute($store);

            $session = $store->openSession();
            try {
                $customer = new Customer();
                $customer->location = "PT CT";
                $customer->occupation = "Marketing";
                $customer->customerId = "1";
                $customer->headingId = "2";
                $session->store($customer, "Customers/2");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $stats = new QueryStatistics();
                $session->advanced()->documentQuery(Customer::class, CustomersIndex::class)
                    ->statistics($stats)
                    ->whereLucene("occupation", "Marketing")
                    ->distinct()
                    ->selectFields(Customer::class, "customerId")
                    ->take(20)
                    ->include(DocumentsIndexingFields::DOCUMENT_ID_FIELD_NAME)
                    ->toList();

                $this->assertNotNull($session->load(Customer::class, "Customers/2"));
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
