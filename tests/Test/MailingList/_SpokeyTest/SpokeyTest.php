<?php

namespace tests\RavenDB\Test\MailingList\_SpokeyTest;

use DateTime;
use RavenDB\Documents\DocumentStore;
use ReflectionProperty;
use tests\RavenDB\RavenTestHelper;
use tests\RavenDB\RemoteTestBase;

class SpokeyTest extends RemoteTestBase
{
    private bool $internalIdIsIdentity = false;

    protected function customizeStore(DocumentStore &$store): void
    {
        if ($this->internalIdIsIdentity) {
            $store->getConventions()->setFindIdentityProperty(fn(ReflectionProperty $property) => $property->getName() == "internalId");
        }
    }

    public function testCanQueryEmptyList(): void
    {
        $this->assertQueryOnEmptyCollection("zipCodes2", "zipCodes2.Count");
    }

    public function testCanQueryEmptyArray(): void
    {
        $this->assertQueryOnEmptyCollection("zipCodes", "zipCodes.Length");
    }

    private function assertQueryOnEmptyCollection(string $property, string $field): void
    {
        $user = new Employee();
        $user->setFirstName("Joe");
        $user->{"set" . ucfirst($property)}([]);

        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $result = $session->query(Employee::class)
                    ->waitForNonStaleResults()
                    ->whereEquals($field, 0)
                    ->toList();

                RavenTestHelper::assertNoIndexErrors($store);
                $this->assertCount(1, $result);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanProjectInternalIdFromTransformResults2(): void
    {
        $taxonomyCode1 = new TaxonomyCode();
        $taxonomyCode1->effectiveFrom = new DateTime("2011-01-01");
        $taxonomyCode1->effectiveThrough = new DateTime("2011-02-01");
        $taxonomyCode1->internalId = "taxonomycodetests/1";
        $taxonomyCode1->name = "ANESTHESIOLOGY";
        $taxonomyCode1->code = "207L00000X";

        $reference = new Reference();
        $reference->internalId = $taxonomyCode1->internalId;
        $reference->name = $taxonomyCode1->name;

        $provider1 = new Provider1();
        $provider1->name = "Joe Schmoe";
        $provider1->taxonomyCodeRef = $reference;

        $this->internalIdIsIdentity = true;
        $store = $this->getDocumentStore("t18_spokey_internal_id");
        try {
            $session = $store->openSession();
            try {
                $session->store($taxonomyCode1);
                $session->store($provider1);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            (new IdentityProjectionIndex1())->execute($store);

            $session = $store->openSession();
            try {
                $result = $session->query(Provider1::class, IdentityProjectionIndex1::class)
                    ->waitForNonStaleResults()
                    ->first();

                $this->assertEquals($provider1->name, $result->name);
                $this->assertNotNull($provider1->internalId);
                $this->assertEquals($provider1->internalId, $result->internalId);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
