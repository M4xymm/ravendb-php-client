<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4041Test;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4041Test extends RemoteTestBase
{
    public function testStreamingReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_stream");
        try {
            $session = $store->openSession();
            try {
                $count = 0;
                foreach ($session->advanced()->streamStartingWith(Customer::class, "customers/") as $result) {
                    $count++;
                    /** @var Customer $customer */
                    $customer = $result->getDocument();
                    $this->assertNotNull($customer->id);
                    $this->assertEquals("John", $customer->name);
                    $this->assertEquals("Tel Aviv", $customer->address);

                    $this->assertNotNull($result->getId());
                    $this->assertNotNull($result->getChangeVector());
                    $metadata = $result->getMetadata();
                    $this->assertNotNull($metadata->get(DocumentsMetadata::RAVEN_PHP_TYPE));
                    $this->assertNotNull($metadata->get(DocumentsMetadata::COLLECTION));
                    $this->assertNotNull($metadata->get(DocumentsMetadata::LAST_MODIFIED));
                }
                $this->assertEquals(1, $count);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testStreamingQueryReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t18_4041_stream_query");
        try {
            $session = $store->openSession();
            try {
                $count = 0;
                $query = $session->query(Customer::class, Customers_ByName::class);
                foreach ($session->advanced()->stream($query) as $result) {
                    $count++;
                    /** @var Customer $customer */
                    $customer = $result->getDocument();
                    $this->assertNotNull($customer->id);
                    $this->assertEquals("John", $customer->name);
                    $this->assertEquals("Tel Aviv", $customer->address);

                    $this->assertNotNull($result->getId());
                    $this->assertNotNull($result->getChangeVector());
                    $metadata = $result->getMetadata();
                    $this->assertNotNull($metadata->get(DocumentsMetadata::RAVEN_PHP_TYPE));
                    $this->assertNotNull($metadata->get(DocumentsMetadata::COLLECTION));
                    $this->assertNotNull($metadata->get(DocumentsMetadata::INDEX_SCORE));
                    $this->assertNotNull($metadata->get(DocumentsMetadata::LAST_MODIFIED));
                }
                $this->assertEquals(1, $count);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_query");
        try {
            $session = $store->openSession();
            try {
                $customer = $session->query(Customer::class)->firstOrDefault();
                $this->assertCustomerWithMetadata($session, $customer);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_load");
        try {
            $session = $store->openSession();
            try {
                $customer = $session->load(Customer::class, "customers/1-A");
                $this->assertCustomerWithMetadata($session, $customer);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadWithBigKeyReturnsMetadata(): void
    {
        $id = str_repeat("a", 130);
        $store = $this->createStoreWithCustomers("t14_4041_big_key", $id);
        try {
            $this->assertRawDocumentWithMetadata($store, $id);
        } finally {
            $store->close();
        }
    }

    public function testMultiLoadReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_multi_load", null, 2);
        try {
            $session = $store->openSession();
            try {
                $customers = $session->load(Customer::class, ["customers/1-A", "customers/2-A"]);
                $this->assertCount(2, $customers);
                foreach ($customers as $customer) {
                    $this->assertCustomerWithMetadata($session, $customer);
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadLazilyReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_lazy");
        try {
            $session = $store->openSession();
            try {
                $customer = $session->advanced()->lazily()->load(Customer::class, "customers/1-A")->getValue();
                $this->assertCustomerWithMetadata($session, $customer);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testGetReturnsMetadata(): void
    {
        $store = $this->createStoreWithCustomers("t14_4041_get");
        try {
            $this->assertRawDocumentWithMetadata($store, "customers/1-A");
        } finally {
            $store->close();
        }
    }

    private function createStoreWithCustomers(string $database, ?string $id = null, int $count = 1): DocumentStoreInterface
    {
        $store = $this->getDocumentStore($database);
        (new Customers_ByName())->execute($store);

        $session = $store->openSession();
        try {
            for ($i = 0; $i < $count; $i++) {
                $session->store(Customer::create("John", "Tel Aviv"), $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $this->waitForIndexing($store);

        return $store;
    }

    private function assertCustomerWithMetadata(DocumentSessionInterface $session, ?Customer $customer): void
    {
        $this->assertNotNull($customer);
        $this->assertNotNull($customer->id);
        $this->assertEquals("John", $customer->name);
        $this->assertEquals("Tel Aviv", $customer->address);

        $metadata = $session->advanced()->getMetadataFor($customer);
        $this->assertNotNull($metadata->get(DocumentsMetadata::CHANGE_VECTOR));
        $this->assertNotNull($metadata->get(DocumentsMetadata::RAVEN_PHP_TYPE));
        $this->assertNotNull($metadata->get(DocumentsMetadata::COLLECTION));
        $this->assertNotNull($metadata->get(DocumentsMetadata::LAST_MODIFIED));
    }

    private function assertRawDocumentWithMetadata(DocumentStoreInterface $store, string $id): void
    {
        $command = GetDocumentsCommand::forSingleDocument($id);
        $store->getRequestExecutor()->execute($command);

        $customer = $command->getResult()->getResults()[0];
        $this->assertNotNull($customer);
        $this->assertEquals("John", $customer["name"]);
        $this->assertEquals("Tel Aviv", $customer["address"]);

        $metadata = $customer[DocumentsMetadata::KEY];
        $this->assertEquals($id, $metadata[DocumentsMetadata::ID]);
        $this->assertNotNull($metadata[DocumentsMetadata::CHANGE_VECTOR]);
        $this->assertNotNull($metadata[DocumentsMetadata::RAVEN_PHP_TYPE]);
        $this->assertNotNull($metadata[DocumentsMetadata::COLLECTION]);
        $this->assertNotNull($metadata[DocumentsMetadata::LAST_MODIFIED]);
    }
}
