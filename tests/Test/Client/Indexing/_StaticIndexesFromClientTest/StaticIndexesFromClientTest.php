<?php

namespace tests\RavenDB\Test\Client\Indexing\_StaticIndexesFromClientTest;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Indexes\IndexDefinitionCompareDifferences;
use RavenDB\Documents\Indexes\IndexType;
use RavenDB\Documents\Operations\Indexes\GetIndexOperation;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use RavenDB\Documents\Operations\Indexes\StartIndexingOperation;
use RavenDB\Documents\Operations\Indexes\StopIndexingOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class StaticIndexesFromClientTest extends RemoteTestBase
{
    public function testCanPut(): void
    {
        $store = $this->getDocumentStore("t18_static_put");
        try {
            $session = $store->openSession();
            try {
                foreach (["Fitzchak", "Arek"] as $name) {
                    $user = new User();
                    $user->setName($name);
                    $session->store($user);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $input = self::mapIndex("from user in docs.Users select new { user.name }");
            $store->maintenance()->send(new PutIndexesOperation($input));

            $this->assertIndexDefinitionEquals($input, $this->getUsersByName($store));
        } finally {
            $store->close();
        }
    }

    public function testCanPutAndReplace(): void
    {
        $store = $this->getDocumentStore("t18_static_put_replace");
        try {
            $this->storeUsersAndAges($store);

            $input = self::mapIndex("from user in docs.UserAndAges select new { user.name }");
            $input2 = self::mapIndex("from user in docs.UserAndAges select new { user.age }");

            $store->maintenance()->send(new PutIndexesOperation($input));
            $this->assertIndexDefinitionEquals($input, $this->getUsersByName($store));

            $store->maintenance()->send(new PutIndexesOperation($input2));
            $this->waitForIndexing($store);

            $output2 = $this->getUsersByName($store);
            $this->assertEquals("Users_ByName", $output2->getName());
            $this->assertIndexDefinitionEquals($input2, $output2);
        } finally {
            $store->close();
        }
    }

    public function testCanPutReplaceAndBackToOriginal(): void
    {
        $store = $this->getDocumentStore("t18_static_put_replace_back");
        try {
            $this->storeUsersAndAges($store);

            $input = self::mapIndex("from user in docs.UserAndAges select new { user.name }");
            $input2 = self::mapIndex("from user in docs.UserAndAges select new { user.age }");

            $store->maintenance()->send(new PutIndexesOperation($input));
            $this->assertIndexDefinitionEquals($input, $this->getUsersByName($store));

            $store->maintenance()->send(new StopIndexingOperation());
            $store->maintenance()->send(new PutIndexesOperation($input2));
            $store->maintenance()->send(new PutIndexesOperation($input));
            $store->maintenance()->send(new StartIndexingOperation());
            $this->waitForIndexing($store);

            $this->assertIndexDefinitionEquals($input, $this->getUsersByName($store));
        } finally {
            $store->close();
        }
    }

    private static function mapIndex(string $map): IndexDefinition
    {
        $definition = new IndexDefinition();
        $definition->setName("Users_ByName");
        $definition->setMaps([$map]);
        $definition->setType(IndexType::map());
        return $definition;
    }

    private function getUsersByName(DocumentStoreInterface $store): IndexDefinition
    {
        return $store->maintenance()->send(new GetIndexOperation("Users_ByName"));
    }

    private function storeUsersAndAges(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $session->store(UserAndAge::create("Boki", 14));
            $session->store(UserAndAge::create("Toli", 5));
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function assertIndexDefinitionEquals(IndexDefinition $expected, IndexDefinition $actual): void
    {
        $significant = IndexDefinitionCompareDifferences::MAPS
            | IndexDefinitionCompareDifferences::REDUCE
            | IndexDefinitionCompareDifferences::CONFIGURATION
            | IndexDefinitionCompareDifferences::FIELDS;

        $this->assertEquals(IndexDefinitionCompareDifferences::NONE, $expected->compare($actual) & $significant);
    }
}
