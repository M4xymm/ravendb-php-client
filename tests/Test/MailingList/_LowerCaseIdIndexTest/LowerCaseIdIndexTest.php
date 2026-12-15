<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

use tests\RavenDB\RemoteTestBase;

class LowerCaseIdIndexTest extends RemoteTestBase
{
    public function testCanIndexAndQuery(): void
    {
        $store = $this->getDocumentStore("t18_lower_case_id_index");
        try {
            (new UserToResource_Index())->execute($store);

            $session = $store->openSession();
            try {
                $session->store(Resource::create("r1", "Car", [self::reference("rg1", "RG1")]));
                $session->store(Resource::create("r2", "Truck", [self::reference("rg1", "RG1")]));
                $session->store(ResourceGroup::create("rg1", "RG1",
                    [self::reference("r1", "Car"), self::reference("r2", "Truck")],
                    [self::reference("rug1", "RUG1")]));
                $session->store(ResourceUserGroup::create("rug1", "RUG1",
                    [self::reference("rg1", "RG1")],
                    [self::reference("u1", "Tester")]));
                $session->store(User::create("u1", "Tester", [self::reference("rug1", "RUG1")]));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $firstTest = $session->advanced()->documentQuery(ResourceToUserIndexData::class, UserToResource_Index::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("name", "Tester")
                    ->firstOrDefault();

                $this->assertNotNull($firstTest);
                $this->assertNotNull($firstTest->userId);

                $secondTest = $session->advanced()->documentQuery(ResourceToUserIndexData::class, UserToResource_Index::class)
                    ->whereEquals("userId", $firstTest->userId)
                    ->firstOrDefault();

                $this->assertNotNull($secondTest);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function reference(string $id, string $name): array
    {
        return ["id" => $id, "name" => $name];
    }
}
