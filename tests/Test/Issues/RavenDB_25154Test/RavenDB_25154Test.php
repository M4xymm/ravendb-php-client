<?php

namespace tests\RavenDB\Test\Issues\RavenDB_25154Test;

use Closure;
use DateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\Batches\BatchTrackChangesCommandData;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\BeforeStoreEventArgs;
use RavenDB\Documents\Session\DocumentInfo;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\OptimisticConcurrencyMode;
use RavenDB\Documents\Session\SaveChangesData;
use RavenDB\Documents\Session\SessionOptions;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionCreationOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Exceptions\ConcurrencyException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriberErrorException;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionClosedException;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Infrastructure\Entity\Address;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class RavenDB_25154Test extends RemoteTestBase
{
    private const string JERRY = "employees/1-A";
    private const string EGOR = "employees/2-A";

    private ?OptimisticConcurrencyMode $conventionsMode = null;

    protected function setUp(): void
    {
        parent::setUp();
        if (version_compare(TestRunGuard::getServerVersionAsString(), "7.2", "<")) {
            $this->markTestSkipped("BatchTrackChanges requires RavenDB 7.2 or later.");
        }
    }

    protected function customizeStore(DocumentStore &$store): void
    {
        if ($this->conventionsMode !== null) {
            $store->getConventions()->setOptimisticConcurrencyMode($this->conventionsMode);
        }
    }

    private static function options(OptimisticConcurrencyMode $mode): SessionOptions
    {
        $options = new SessionOptions();
        $options->setOptimisticConcurrencyMode($mode);
        return $options;
    }

    private static function address(?string $city = null, ?string $street = null): Address
    {
        $address = new Address();
        $address->setCity($city);
        $address->setStreet($street);
        return $address;
    }

    private static function storeJerryAndEgor(DocumentStoreInterface $store, bool $withJerry = true): void
    {
        $session = $store->openSession();
        try {
            if ($withJerry) {
                $session->store(new Employee("Jerry"), self::JERRY);
            }
            $session->store(new Employee("Egor", self::address(street: "Ahad Ha'am")), self::EGOR);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function modifyEgorInSession(DocumentSessionInterface $session): void
    {
        $session->load(Employee::class, self::EGOR)->setAddress(self::address(street: "Mul HaHof Village"));
    }

    private static function modifyInBackground(DocumentStoreInterface $store, string $id, callable $change): string
    {
        $session = $store->openSession();
        try {
            $entity = $session->load(Employee::class, $id) ?? new Employee();
            $change($entity);
            $session->store($entity, $id);
            $session->saveChanges();
            return $session->advanced()->getChangeVectorFor($entity);
        } finally {
            $session->close();
        }
    }

    private static function moveJerryToHadera(DocumentStoreInterface $store): string
    {
        return self::modifyInBackground($store, self::JERRY, function (Employee $e) {
            $e->setAddress(self::address(city: "Hadera"));
        });
    }

    private function assertConcurrencyViolation(
        DocumentSessionInterface $session,
        string $messagePart,
        string $id = self::JERRY,
        ?string $actual = null,
        ?string $expected = null
    ): void {
        try {
            $session->saveChanges();
        } catch (ConcurrencyException $e) {
            $this->assertStringContainsString($messagePart, $e->getMessage());
            $this->assertEquals($id, $e->getId());
            if ($actual !== null) {
                $this->assertSame($actual, $e->getActualChangeVector());
            }
            if ($expected !== null) {
                $this->assertSame($expected, $e->getExpectedChangeVector());
            }
            return;
        }
        $this->fail("Expected ConcurrencyException for " . $id);
    }

    private function assertStored(DocumentStoreInterface $store, string $egorStreet, ?string $jerryCity, bool $jerryExists = true): void
    {
        $session = $store->openSession();
        try {
            $egor = $session->load(Employee::class, self::EGOR);
            $this->assertEquals("Egor", $egor->getFirstName());
            $this->assertEquals($egorStreet, $egor->getAddress()->getStreet());

            $jerry = $session->load(Employee::class, self::JERRY);
            if (!$jerryExists) {
                $this->assertNull($jerry);
                return;
            }
            $this->assertEquals($jerryCity, $jerry->getAddress()?->getCity());
        } finally {
            $session->close();
        }
    }

    private static function trackedIdsSentToServer(SaveChangesData $data): array
    {
        return array_keys(self::trackedEntitiesSentToServer($data));
    }

    private static function trackedEntitiesSentToServer(SaveChangesData $data): array
    {
        foreach ($data->getSessionCommands() as $command) {
            if ($command instanceof BatchTrackChangesCommandData) {
                return (array) $command->serialize(null)['TrackedEntities'];
            }
        }
        return [];
    }

    private static function storeEmployees(DocumentStoreInterface $store, array $employeesById): void
    {
        $session = $store->openSession();
        try {
            foreach ($employeesById as $id => $employee) {
                $session->store($employee, $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function storeJerryWithAddress(DocumentStoreInterface $store, bool $withEgor = true): string
    {
        $session = $store->openSession();
        try {
            $address = self::address(city: "Harish", street: "Erets Rd");
            $session->store($address);
            $addressId = $session->advanced()->getDocumentId($address);
            $address->setId($addressId);
            $session->store(new Employee("Jerry", $address), self::JERRY);
            if ($withEgor) {
                $session->store(new Employee("Egor", self::address(street: "Ahad Ha'am")), self::EGOR);
            }
            $session->saveChanges();
            return $addressId;
        } finally {
            $session->close();
        }
    }

    private static function moveAddressToHadera(DocumentStoreInterface $store, string $addressId): string
    {
        $session = $store->openSession();
        try {
            $address = $session->load(Address::class, $addressId);
            $address->setCity("Hadera");
            $session->saveChanges();
            return $session->advanced()->getChangeVectorFor($address);
        } finally {
            $session->close();
        }
    }

    private static function loadExternally(DocumentStoreInterface $store, string $className, string $id): array
    {
        $session = $store->openSession();
        try {
            $entity = $session->load($className, $id);
            return [$entity, $session->advanced()->getChangeVectorFor($entity)];
        } finally {
            $session->close();
        }
    }

    private static function externalDocumentInfo(string $id, object $entity, string $changeVector, string $collection = "Employees"): DocumentInfo
    {
        $info = new DocumentInfo();
        $info->setId($id);
        $info->setEntity($entity);
        $info->setChangeVector($changeVector);
        $info->setMetadata([
            DocumentsMetadata::COLLECTION => $collection,
            DocumentsMetadata::CHANGE_VECTOR => $changeVector,
        ]);
        return $info;
    }

    public function testShouldThrowWhenTrackedEntityWasChangedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                self::modifyEgorInSession($session);
                $expected = $session->advanced()->getChangeVectorFor($jerry);

                $actual = self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: $actual, expected: $expected);
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenNoCommandsInSessionButTrackedEntityWasChangedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                self::modifyEgorInSession($session);
                $expected = $session->advanced()->getChangeVectorFor($jerry);
                $session->saveChanges();

                $actual = self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: $actual, expected: $expected);
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Mul HaHof Village", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityIsNullButThenWasAddedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store, withJerry: false);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $this->assertNull($session->load(Employee::class, self::JERRY));
                self::modifyEgorInSession($session);

                $actual = self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setFirstName("Jerry");
                    $e->setAddress(self::address(city: "Hadera"));
                });

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: $actual, expected: "");
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityDeletedByEntityButThenWasEditedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $session->delete($jerry);
                self::modifyEgorInSession($session);
                $expected = $session->advanced()->getChangeVectorFor($jerry);

                $actual = self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation(
                    $session,
                    "Document " . self::JERRY . " has change vector " . $actual . ", but Delete was called with change vector '" . $expected . "'",
                    actual: $actual,
                    expected: $expected
                );
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenTrackedEntityDeletedByIdWithoutChangeVectorAndNotEditedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                $session->delete(self::JERRY);
                self::modifyEgorInSession($session);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Mul HaHof Village", null, jerryExists: false);
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityDeletedByIdWithWrongChangeVector(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $actual = $session->advanced()->getChangeVectorFor($jerry);
                $session->delete(self::JERRY, "test");
                self::modifyEgorInSession($session);

                $this->assertConcurrencyViolation(
                    $session,
                    "Document " . self::JERRY . " has change vector " . $actual . ", but Delete was called with change vector 'test'",
                    actual: $actual,
                    expected: "test"
                );
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", null);
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityDeletedByIdButThenWasEditedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $expected = $session->advanced()->getChangeVectorFor($jerry);
                $session->delete(self::JERRY);
                self::modifyEgorInSession($session);

                $actual = self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: $actual, expected: $expected);
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityIncludedBySessionButThenWasEditedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $address = self::address(city: "Harish", street: "Erets Rd");
                $session->store($address);
                $addressId = $session->advanced()->getDocumentId($address);
                $session->store(new Employee("Jerry", $address), self::JERRY);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->include("address.id")->load(Employee::class, self::JERRY);
                $requests = $session->advanced()->getNumberOfRequests();
                $address = $session->load(Address::class, $jerry->getAddress()->getId());
                $this->assertEquals($requests, $session->advanced()->getNumberOfRequests());
                $expected = $session->advanced()->getChangeVectorFor($address);

                $background = $store->openSession();
                try {
                    $a = $background->load(Address::class, $addressId);
                    $a->setCity("Hadera");
                    $background->saveChanges();
                    $actual = $background->advanced()->getChangeVectorFor($a);
                } finally {
                    $background->close();
                }

                $this->assertConcurrencyViolation($session, "Document '" . $addressId . "' has been modified", $addressId, $actual, $expected);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenMissingIncludedEntityWasAddedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $address = self::address(city: "Harish");
                $address->setId("addresses/1-A");
                $session->store(new Employee("Jerry", $address), self::JERRY);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->include("address.id")->load(Employee::class, self::JERRY);
                $this->assertNull($session->load(Address::class, "addresses/1-A"));

                $background = $store->openSession();
                try {
                    $background->store(self::address(city: "Hadera"), "addresses/1-A");
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $this->assertConcurrencyViolation($session, "Document 'addresses/1-A' has been modified", "addresses/1-A", expected: "");
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenTrackedEntityEvictedFromSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                self::modifyEgorInSession($session);
                $session->advanced()->evict($jerry);

                self::moveJerryToHadera($store);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Mul HaHof Village", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenEntityModifiedInBackgroundSessionButThenRefreshed(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $session->load(Employee::class, self::EGOR);

                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setAddress(self::address(city: "Tel Aviv"));
                });

                $session->advanced()->refresh($jerry);
                $this->assertEquals("Tel Aviv", $jerry->getAddress()->getCity());

                self::modifyEgorInSession($session);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Mul HaHof Village", "Tel Aviv");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityLoadedButThenWasDeletedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $expected = $session->advanced()->getChangeVectorFor($jerry);

                $background = $store->openSession();
                try {
                    $background->delete(self::JERRY);
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: "", expected: $expected);
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", null, jerryExists: false);
        } finally {
            $store->close();
        }
    }

    public function testSessionOptionsShouldOverrideConventions(): void
    {
        $this->conventionsMode = OptimisticConcurrencyMode::writesAndReads();
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::none()));
            try {
                $session->load(Employee::class, self::JERRY);
                self::moveJerryToHadera($store);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testWritesAndReadsShouldStillDetectConcurrencyOnReadOnlyEntityWhenModifiedEntityIsExcludedFromTrackCommand(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                $session->load(Employee::class, self::EGOR)->setAddress(self::address(street: "New Street"));

                self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, self::JERRY);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWritesAndReadsShouldStillDetectConcurrencyOnModifiedEntityViaPutCommand(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                $session->load(Employee::class, self::EGOR)->setAddress(self::address(street: "New Street"));

                self::modifyInBackground($store, self::EGOR, function (Employee $e) {
                    $e->setAddress(self::address(street: "Background Street"));
                });

                $this->assertConcurrencyViolation($session, self::EGOR, self::EGOR);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWritesAndReadsModifiedEntityShouldBeExcludedFromBatchTrackChangesCommand(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $session->store(new Employee("Jerry"), "employees/1-A");
                $session->store(new Employee("Egor"), "employees/2-A");
                $session->store(new Employee("Dana"), "employees/3-A");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, ["employees/1-A", "employees/2-A", "employees/3-A"]);
                $session->load(Employee::class, "employees/2-A")->setFirstName("Egor Modified");

                $data = $session->prepareForSaveChanges();

                $this->assertEquals(["employees/2-a"], array_keys($data->getIdsAlreadyCheckedForConcurrency()));
                $this->assertEquals(["employees/1-A", "employees/3-A"], self::trackedIdsSentToServer($data));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWritesAndReadsDeferredDeleteByIdIsStillCheckedByBatchTrackChangesCommand(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, [self::JERRY, self::EGOR]);
                $session->delete(self::EGOR);

                $data = $session->prepareForSaveChanges();

                $this->assertEmpty($data->getIdsAlreadyCheckedForConcurrency());
                $this->assertEquals([self::JERRY, self::EGOR], self::trackedIdsSentToServer($data));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWritesFromConventionsShouldBeInheritedAndNotTrackEntities(): void
    {
        $this->conventionsMode = OptimisticConcurrencyMode::writes();
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession();
            try {
                $this->assertTrue($session->advanced()->getOptimisticConcurrencyMode()->isWrites());

                $jerry = $session->load(Employee::class, self::JERRY);
                $this->assertFalse($session->getTrackedEntitiesHolder()->contains(self::JERRY));

                $jerry->setFirstName("Modified");
                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setFirstName("Background");
                });

                $this->assertConcurrencyViolation($session, self::JERRY);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWritesAndReadsConcurrencyCheckModeDisabledShouldStillBeTracked(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                $session->store(new Employee("NewEmployee"), "employees/3-A");

                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setFirstName("Background");
                });

                $this->assertConcurrencyViolation($session, self::JERRY);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenEntityIncludedByIdInSessionButThenWasEditedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $addressId = self::storeJerryWithAddress($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->include("address.id")->load(Employee::class, self::JERRY);
                self::modifyEgorInSession($session);

                $expected = $session->includedDocumentsById->getValue($addressId)->getChangeVector();
                $this->assertNotEmpty($expected);

                $actual = self::moveAddressToHadera($store, $addressId);

                $this->assertConcurrencyViolation($session, "Document '" . $addressId . "' has been modified", $addressId, $actual, $expected);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Ahad Ha'am", $session->load(Employee::class, self::EGOR)->getAddress()->getStreet());
                $this->assertEquals("Hadera", $session->load(Address::class, $addressId)->getCity());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenNonExistsEntityIncludedBySessionButThenWasNotAddedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $address = self::address(city: "Harish", street: "Erets Rd");
            $address->setId("addresses/1-A");
            self::storeEmployees($store, [
                self::JERRY => new Employee("Jerry", $address),
                self::EGOR => new Employee("Egor", self::address(street: "Ahad Ha'am")),
            ]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->include("address.id")->load(Employee::class, self::JERRY);

                $requests = $session->advanced()->getNumberOfRequests();
                $this->assertNull($session->load(Address::class, $jerry->getAddress()->getId()));
                $this->assertEquals($requests, $session->advanced()->getNumberOfRequests());

                self::modifyEgorInSession($session);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Mul HaHof Village", $session->load(Employee::class, self::EGOR)->getAddress()->getStreet());
                $this->assertNull($session->load(Address::class, "addresses/1-A"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenIncludedDocumentEvictedFromSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            $addressId = self::storeJerryWithAddress($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->include("address.id")->load(Employee::class, self::JERRY);

                $requests = $session->advanced()->getNumberOfRequests();
                $address = $session->load(Address::class, $jerry->getAddress()->getId());
                $this->assertNotNull($address);
                $this->assertEquals($requests, $session->advanced()->getNumberOfRequests());

                $expected = $session->advanced()->getChangeVectorFor($address);
                $session->advanced()->evict($address);
                self::modifyEgorInSession($session);

                $this->assertNotEquals($expected, self::moveAddressToHadera($store, $addressId));

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Mul HaHof Village", $session->load(Employee::class, self::EGOR)->getAddress()->getStreet());
                $this->assertEquals("Hadera", $session->load(Address::class, $addressId)->getCity());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenRefreshedEntityModifiedInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [
                self::JERRY => new Employee("Jerry", self::address(city: "Hadera")),
                self::EGOR => new Employee("Egor", self::address(street: "Ahad Ha'am")),
            ]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $session->load(Employee::class, self::EGOR);

                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setAddress(self::address(city: "Tel Aviv"));
                });

                $session->advanced()->refresh($jerry);
                $this->assertEquals("Tel Aviv", $jerry->getAddress()->getCity());
                $expected = $session->advanced()->getChangeVectorFor($jerry);

                self::modifyEgorInSession($session);

                $actual = self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setFirstName("Jeremy");
                });
                $this->assertNotEquals($expected, $actual);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified", actual: $actual, expected: $expected);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Ahad Ha'am", $session->load(Employee::class, self::EGOR)->getAddress()->getStreet());
                $jerry = $session->load(Employee::class, self::JERRY);
                $this->assertEquals("Jeremy", $jerry->getFirstName());
                $this->assertEquals("Tel Aviv", $jerry->getAddress()->getCity());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldUpdateChangeVectorWhenRefreshingMultipleEntities(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [
                self::JERRY => new Employee("Jerry"),
                self::EGOR => new Employee("Egor"),
                "employees/3-A" => new Employee("Alice"),
            ]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $egor = $session->load(Employee::class, self::EGOR);
                $alice = $session->load(Employee::class, "employees/3-A");

                $jerryCv = $session->advanced()->getChangeVectorFor($jerry);
                $egorCv = $session->advanced()->getChangeVectorFor($egor);
                $aliceCv = $session->advanced()->getChangeVectorFor($alice);

                $background = $store->openSession();
                try {
                    $background->load(Employee::class, self::JERRY)->setFirstName("Jeremy");
                    $background->load(Employee::class, self::EGOR)->setFirstName("Greg");
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $session->advanced()->refresh([$jerry, $egor, $alice]);

                $this->assertNotEquals($jerryCv, $session->advanced()->getChangeVectorFor($jerry));
                $this->assertNotEquals($egorCv, $session->advanced()->getChangeVectorFor($egor));
                $this->assertEquals($aliceCv, $session->advanced()->getChangeVectorFor($alice));

                $this->assertEquals("Jeremy", $jerry->getFirstName());
                $this->assertEquals("Greg", $egor->getFirstName());
                $this->assertEquals("Alice", $alice->getFirstName());

                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenEvictingEntityDuringOnBeforeStore(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry")]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);

                $evictError = null;
                $session->advanced()->addBeforeStoreListener(function ($sender, BeforeStoreEventArgs $args) use ($session, &$evictError) {
                    try {
                        $session->advanced()->evict($args->getEntity());
                    } catch (IllegalStateException $e) {
                        $evictError = $e;
                    }
                });

                $jerry->setFirstName("Jeremy");
                $session->saveChanges();

                $this->assertInstanceOf(IllegalStateException::class, $evictError);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldHandleEvictAndReloadWithTrackingEnabled(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry", self::address(city: "Hadera"))]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $originalCv = $session->advanced()->getChangeVectorFor($jerry);

                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->getAddress()->setCity("Tel Aviv");
                });

                $session->advanced()->evict($jerry);

                $reloaded = $session->load(Employee::class, self::JERRY);
                $this->assertNotSame($jerry, $reloaded);
                $this->assertNotEquals($originalCv, $session->advanced()->getChangeVectorFor($reloaded));
                $this->assertEquals("Tel Aviv", $reloaded->getAddress()->getCity());

                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->setFirstName("Jeremy");
                });

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified");
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public static function evictBeforeOrAfterBackgroundChange(): array
    {
        return [
            "evict after background change" => [false],
            "evict before background change" => [true],
        ];
    }

    #[DataProvider("evictBeforeOrAfterBackgroundChange")]
    public function testShouldNotThrowWhenEvictedEntityWasModifiedInBackgroundSession(bool $evictFirst): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [
                self::JERRY => new Employee("Jerry", self::address(city: "Hadera")),
                self::EGOR => new Employee("Egor", self::address(street: "Ahad Ha'am")),
            ]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                self::modifyEgorInSession($session);

                if ($evictFirst) {
                    $session->advanced()->evict($jerry);
                }
                self::modifyInBackground($store, self::JERRY, function (Employee $e) {
                    $e->getAddress()->setCity("Tel Aviv");
                });
                if (!$evictFirst) {
                    $session->advanced()->evict($jerry);
                }

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Mul HaHof Village", $session->load(Employee::class, self::EGOR)->getAddress()->getStreet());
                $jerry = $session->load(Employee::class, self::JERRY);
                $this->assertEquals("Jerry", $jerry->getFirstName());
                $this->assertEquals("Tel Aviv", $jerry->getAddress()->getCity());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotTrackAfterEvictingAllLoadedEntities(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry"), self::EGOR => new Employee("Egor")]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $egor = $session->load(Employee::class, self::EGOR);
                $this->assertEquals(2, $session->documentsByEntity->size());

                $session->advanced()->evict($jerry);
                $session->advanced()->evict($egor);
                $this->assertEquals(0, $session->documentsByEntity->size());

                $background = $store->openSession();
                try {
                    $background->load(Employee::class, self::JERRY)->setFirstName("Jeremy");
                    $background->load(Employee::class, self::EGOR)->setFirstName("Greg");
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Jeremy", $session->load(Employee::class, self::JERRY)->getFirstName());
                $this->assertEquals("Greg", $session->load(Employee::class, self::EGOR)->getFirstName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldRefreshAndMaintainTrackingWhenEntityModifiedLocally(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry", self::address(city: "Hadera"))]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $jerry->getAddress()->setStreet("Local Street");

                $session->advanced()->refresh($jerry);

                $this->assertNull($jerry->getAddress()->getStreet());
                $this->assertEquals("Hadera", $jerry->getAddress()->getCity());
                $this->assertTrue($session->advanced()->isLoaded(self::JERRY));

                $jerry->setFirstName("Jeremy");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("Jeremy", $session->load(Employee::class, self::JERRY)->getFirstName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldTrackExternalEntityWhenRegisteredInSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                [$egor, $egorCv] = self::loadExternally($store, Employee::class, self::EGOR);

                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo(self::EGOR, $egor, $egorCv));
                $this->assertTrue($session->getTrackedEntitiesHolder()->contains(self::EGOR));

                $actual = self::modifyInBackground($store, self::EGOR, function (Employee $e) {
                    $e->setAddress(self::address(street: "Mul HaHof Village"));
                });

                $this->assertConcurrencyViolation(
                    $session,
                    "Document " . self::EGOR . " has change vector " . $actual . ", but Put was called with change vector " . $egorCv,
                    self::EGOR,
                    $actual,
                    $egorCv
                );
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotThrowWhenExternallyTrackedEntityNotModified(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);
                [$egor, $egorCv] = self::loadExternally($store, Employee::class, self::EGOR);

                $info = self::externalDocumentInfo(self::EGOR, $egor, $egorCv);
                $info->setDocument($session->getEntityToJson()->convertEntityToJson($egor, null));
                $session->trackEntity(Employee::class, $info);

                self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified");
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenRegisteringExternalEntityWithDifferentInstanceForSameId(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry")]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $info = self::externalDocumentInfo(self::JERRY, new Employee("Different Jerry"), $session->advanced()->getChangeVectorFor($jerry));

                try {
                    $session->registerExternalLoadedIntoTheSession($info);
                    $this->fail("Expected IllegalStateException");
                } catch (IllegalStateException $e) {
                    $this->assertStringContainsString("is already in the session with a different entity instance", $e->getMessage());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldAllowReregisteringSameEntityInstance(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry")]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $jerryCv = $session->advanced()->getChangeVectorFor($jerry);

                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo(self::JERRY, $jerry, $jerryCv));

                $this->assertEquals([self::JERRY => $jerryCv], self::trackedEntitiesSentToServer($session->prepareForSaveChanges()));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldTrackMultipleExternalEntitiesAndDetectConcurrencyViolations(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [
                self::JERRY => new Employee("Jerry"),
                self::EGOR => new Employee("Egor"),
                "employees/3-A" => new Employee("Alice"),
            ]);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->load(Employee::class, self::JERRY);

                [$egor, $egorCv] = self::loadExternally($store, Employee::class, self::EGOR);
                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo(self::EGOR, $egor, $egorCv));

                [$alice, $aliceCv] = self::loadExternally($store, Employee::class, "employees/3-A");
                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo("employees/3-A", $alice, $aliceCv));

                $tracked = $session->getTrackedEntitiesHolder();
                $this->assertTrue($tracked->contains(self::JERRY));
                $this->assertTrue($tracked->contains(self::EGOR));
                $this->assertTrue($tracked->contains("employees/3-A"));

                $actual = self::modifyInBackground($store, "employees/3-A", function (Employee $e) {
                    $e->setFirstName("Alicia");
                });

                $this->assertConcurrencyViolation(
                    $session,
                    "Document employees/3-A has change vector " . $actual . ", but Put was called with change vector " . $aliceCv,
                    "employees/3-A",
                    $actual,
                    $aliceCv
                );
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldNotTrackExternalEntityWhenNoTrackingModeEnabled(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeEmployees($store, [self::JERRY => new Employee("Jerry"), self::EGOR => new Employee("Egor")]);

            $options = new SessionOptions();
            $options->setNoTracking(true);
            $session = $store->openSession($options);
            try {
                [$egor, $egorCv] = self::loadExternally($store, Employee::class, self::EGOR);
                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo(self::EGOR, $egor, $egorCv));

                $this->assertFalse($session->getTrackedEntitiesHolder()->contains(self::EGOR));

                self::modifyInBackground($store, self::EGOR, function (Employee $e) {
                    $e->setFirstName("Greg");
                });

                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldRemoveFromIncludedWhenRegisteringExternalEntityThatWasIncluded(): void
    {
        $store = $this->getDocumentStore();
        try {
            $addressId = self::storeJerryWithAddress($store, withEgor: false);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $session->include("address.id")->load(Employee::class, self::JERRY);

                $this->assertTrue($session->includedDocumentsById->offsetExists($addressId));
                $this->assertTrue($session->getTrackedEntitiesHolder()->contains($addressId));

                [$address, $addressCv] = self::loadExternally($store, Address::class, $addressId);
                $session->registerExternalLoadedIntoTheSession(self::externalDocumentInfo($addressId, $address, $addressCv, "Addresses"));

                $this->assertFalse($session->includedDocumentsById->offsetExists($addressId));
                $this->assertTrue($session->getTrackedEntitiesHolder()->contains($addressId));

                $actual = self::moveAddressToHadera($store, $addressId);

                $this->assertConcurrencyViolation(
                    $session,
                    "Document " . $addressId . " has change vector " . $actual . ", but Put was called with change vector " . $addressCv,
                    $addressId,
                    $actual,
                    $addressCv
                );
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldThrowWhenTrackedEntityLoadedButThenWasDeletedByEntityInBackgroundSession(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                $expected = $session->advanced()->getChangeVectorFor($jerry);

                $background = $store->openSession();
                try {
                    $background->delete($background->load(Employee::class, self::JERRY));
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $this->assertConcurrencyViolation(
                    $session,
                    "Document '" . self::JERRY . "' has been modified since it was loaded. The expected change vector '" . $expected . "' does not match the current change vector 'string.Empty'.",
                    actual: "",
                    expected: $expected
                );
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", null, jerryExists: false);
        } finally {
            $store->close();
        }
    }

    public static function deleteVariants(): array
    {
        return [
            "session by id, background by id" => [true, true],
            "session by id, background by entity" => [true, false],
            "session by entity, background by id" => [false, true],
            "session by entity, background by entity" => [false, false],
        ];
    }

    #[DataProvider("deleteVariants")]
    public function testShouldThrowWhenTrackedEntityDeletedInSessionWasAlreadyDeletedInBackgroundSession(bool $sessionDeletesById, bool $backgroundDeletesById): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
            try {
                $expected = null;
                if ($sessionDeletesById) {
                    $session->delete(self::JERRY);
                } else {
                    $jerry = $session->load(Employee::class, self::JERRY);
                    $expected = $session->advanced()->getChangeVectorFor($jerry);
                    $session->delete($jerry);
                }

                $background = $store->openSession();
                try {
                    $background->delete($backgroundDeletesById ? self::JERRY : $background->load(Employee::class, self::JERRY));
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                if ($sessionDeletesById) {
                    $session->saveChanges();
                } else {
                    try {
                        $session->saveChanges();
                        $this->fail("Expected ConcurrencyException");
                    } catch (ConcurrencyException $e) {
                        $this->assertStringContainsString("does not exist, but delete was called with change vector", $e->getMessage());
                        $this->assertEquals("employees/1-a", $e->getId());
                        $this->assertNull($e->getActualChangeVector());
                        $this->assertEquals($expected, $e->getExpectedChangeVector());
                    }
                }
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", null, jerryExists: false);
        } finally {
            $store->close();
        }
    }

    public static function egorModifications(): array
    {
        return [
            "modify in session" => ["modifyEgorInSession"],
            "patch after load" => ["modifyEgorInPatchAfterLoad"],
            "patch without load" => ["modifyEgorInPatchNoLoad"],
            "store overwrite after load and evict" => ["modifyEgorWithStoreOverwriteAfterLoadAndEvict"],
            "store overwrite without load" => ["modifyEgorWithStoreOverwriteWithoutLoad"],
            "load and delete by id" => ["modifyEgorWithLoadAndDeleteById"],
            "load and delete by entity" => ["modifyEgorWithLoadAndDeleteByEntity"],
            "multiple patches" => ["modifyEgorWithMultiplePatches"],
            "replace address" => ["modifyEgorByReplacingAddress"],
            "attachment with load" => ["modifyEgorWithAttachmentWithLoad"],
            "attachment without load" => ["modifyEgorWithAttachmentNoLoad"],
            "time series without load" => ["modifyEgorWithTimeSeriesNoLoad"],
            "time series with load" => ["modifyEgorWithTimeSeriesWithLoad"],
            "counter with load" => ["modifyEgorWithCounterWithLoad"],
            "counter without load" => ["modifyEgorWithCounterNoLoad"],
            "revision without load" => ["modifyEgorWithRevisionNoLoad"],
            "revision with load" => ["modifyEgorWithRevisionWithLoad"],
        ];
    }

    private static function modifyEgorInPatchAfterLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->patch($session->load(Employee::class, self::EGOR), "address.street", "Mul HaHof Village");
    }

    private static function modifyEgorInPatchNoLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->patch(self::EGOR, "address.street", "Mul HaHof Village");
    }

    private static function modifyEgorWithStoreOverwriteAfterLoadAndEvict(DocumentSessionInterface $session): void
    {
        $session->advanced()->evict($session->load(Employee::class, self::EGOR));
        self::modifyEgorWithStoreOverwriteWithoutLoad($session);
    }

    private static function modifyEgorWithStoreOverwriteWithoutLoad(DocumentSessionInterface $session): void
    {
        $session->store(new Employee("Egor", self::address(street: "Mul HaHof Village")), self::EGOR);
    }

    private static function modifyEgorWithLoadAndDeleteById(DocumentSessionInterface $session): void
    {
        $session->load(Employee::class, self::EGOR);
        $session->delete(self::EGOR);
    }

    private static function modifyEgorWithLoadAndDeleteByEntity(DocumentSessionInterface $session): void
    {
        $session->delete($session->load(Employee::class, self::EGOR));
    }

    private static function modifyEgorWithMultiplePatches(DocumentSessionInterface $session): void
    {
        $session->advanced()->patch(self::EGOR, "address.street", "Mul HaHof Village");
        $session->advanced()->patch(self::EGOR, "firstName", "Egor");
    }

    private static function modifyEgorByReplacingAddress(DocumentSessionInterface $session): void
    {
        $session->advanced()->patch($session->load(Employee::class, self::EGOR), "address", self::address(city: "Hadera", street: "Mul HaHof Village"));
    }

    private static function modifyEgorWithAttachmentWithLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->attachments()->store($session->load(Employee::class, self::EGOR), "profile-picture", "image data");
    }

    private static function modifyEgorWithAttachmentNoLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->attachments()->store(self::EGOR, "profile-picture", "image data");
    }

    private static function modifyEgorWithTimeSeriesNoLoad(DocumentSessionInterface $session): void
    {
        $session->timeSeriesFor(self::EGOR, "profile-picture-likes")->append(new DateTime(), [322], "super-like");
    }

    private static function modifyEgorWithTimeSeriesWithLoad(DocumentSessionInterface $session): void
    {
        $session->timeSeriesFor($session->load(Employee::class, self::EGOR), "profile-picture-likes")->append(new DateTime(), [322], "super-like");
    }

    private static function modifyEgorWithCounterWithLoad(DocumentSessionInterface $session): void
    {
        $session->countersFor($session->load(Employee::class, self::EGOR))->increment("profile-picture-likes");
    }

    private static function modifyEgorWithCounterNoLoad(DocumentSessionInterface $session): void
    {
        $session->countersFor(self::EGOR)->increment("profile-picture-likes");
    }

    private static function modifyEgorWithRevisionNoLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->revisions()->forceRevisionCreationFor(self::EGOR);
    }

    private static function modifyEgorWithRevisionWithLoad(DocumentSessionInterface $session): void
    {
        $session->advanced()->revisions()->forceRevisionCreationFor($session->load(Employee::class, self::EGOR));
    }

    #[DataProvider("egorModifications")]
    public function testShouldThrowWhenOptimisticConcurrencyModeIsSetViaConventions(string $modifyEgor): void
    {
        $this->conventionsMode = OptimisticConcurrencyMode::writesAndReads();
        $store = $this->getDocumentStore();
        try {
            self::storeJerryAndEgor($store);

            $session = $store->openSession();
            try {
                $jerry = $session->load(Employee::class, self::JERRY);
                self::$modifyEgor($session);
                $this->assertNotEmpty($session->advanced()->getChangeVectorFor($jerry));

                self::moveJerryToHadera($store);

                $this->assertConcurrencyViolation($session, "Document '" . self::JERRY . "' has been modified");
            } finally {
                $session->close();
            }

            $this->assertStored($store, "Ahad Ha'am", "Hadera");
        } finally {
            $store->close();
        }
    }

    private static function storeUsers(DocumentStoreInterface $store, array $namesAndAgesById): void
    {
        $session = $store->openSession();
        try {
            foreach ($namesAndAgesById as $id => [$name, $age]) {
                $user = new User();
                $user->setName($name);
                $user->setAge($age);
                $session->store($user, $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function setUserAgeInBackground(DocumentStoreInterface $store, string $id, int $age): void
    {
        $session = $store->openSession();
        try {
            $session->load(User::class, $id)->setAge($age);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function runSubscription(DocumentStoreInterface $store, string $query, string $className, Closure $processBatch, int $maxDocsPerBatch = 10): ?ConcurrencyException
    {
        $creationOptions = new SubscriptionCreationOptions();
        $creationOptions->setQuery($query);
        $name = $store->subscriptions()->create($creationOptions);

        $workerOptions = new SubscriptionWorkerOptions($name);
        $workerOptions->setCloseWhenNoDocsLeft(true);
        $workerOptions->setMaxDocsPerBatch($maxDocsPerBatch);
        $worker = $store->subscriptions()->getSubscriptionWorker($workerOptions, $className);

        try {
            $worker->run(function (SubscriptionBatch $batch) use ($processBatch) {
                $session = $batch->openSession(self::options(OptimisticConcurrencyMode::writesAndReads()));
                try {
                    $processBatch($batch, $session);
                } finally {
                    $session->close();
                }
            });
        } catch (SubscriptionClosedException $e) {
            $this->assertTrue($e->isNoDocsLeft());
            return null;
        } catch (SubscriberErrorException $e) {
            $this->assertInstanceOf(ConcurrencyException::class, $e->getPrevious());
            return $e->getPrevious();
        }
        $this->fail("Expected the subscription to stop");
    }

    public function testSubscriptionWithTrackAllEntitiesShouldDetectConcurrencyViolations(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30], "users/2-A" => ["Egor", 25]]);

            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store) {
                foreach ($batch->getItems() as $item) {
                    $this->assertNotNull($session->load(User::class, $item->getId()));
                }
                self::setUserAgeInBackground($store, "users/1-A", 31);
                $session->saveChanges();
            });

            $this->assertNotNull($error);
            $this->assertStringContainsString("Document 'users/1-A' has been modified", $error->getMessage());
            $this->assertEquals("users/1-A", $error->getId());
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldNotThrowWhenNoModifications(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30], "users/2-A" => ["Egor", 25]]);

            $processed = 0;
            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use (&$processed) {
                foreach ($batch->getItems() as $item) {
                    $this->assertNotNull($session->load(User::class, $item->getId()));
                }
                $session->saveChanges();
                $processed++;
            });

            $this->assertNull($error);
            $this->assertEquals(1, $processed);
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldTrackIncludedDocuments(): void
    {
        $store = $this->getDocumentStore();
        try {
            $addressId = self::storeJerryWithAddress($store, withEgor: false);

            $requests = null;
            $error = $this->runSubscription($store, "from Employees include address.id", Employee::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store, $addressId, &$requests) {
                foreach ($batch->getItems() as $item) {
                    $employee = $session->load(Employee::class, $item->getId());
                    $this->assertNotNull($session->load(Address::class, $employee->getAddress()->getId()));
                }
                $requests = $session->advanced()->getNumberOfRequests();

                self::moveAddressToHadera($store, $addressId);
                $session->saveChanges();
            });

            $this->assertEquals(0, $requests);
            $this->assertNotNull($error);
            $this->assertStringContainsString("Document '" . $addressId . "' has been modified", $error->getMessage());
            $this->assertEquals($addressId, $error->getId());
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldNotThrowAfterEvict(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30], "users/2-A" => ["Egor", 25]]);

            $processed = 0;
            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store, &$processed) {
                $jerry = $session->load(User::class, "users/1-A");
                $session->load(User::class, "users/2-A");
                $session->advanced()->evict($jerry);

                if ($processed === 0) {
                    self::setUserAgeInBackground($store, "users/1-A", 31);
                }
                $session->saveChanges();
                $processed++;
            });

            $this->assertNull($error);
            $this->assertGreaterThanOrEqual(1, $processed);
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldUpdateChangeVectorAfterRefresh(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30], "users/2-A" => ["Egor", 25]]);

            $processed = 0;
            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store, &$processed) {
                $jerry = $session->load(User::class, "users/1-A");
                $originalCv = $session->advanced()->getChangeVectorFor($jerry);

                if ($processed === 0) {
                    self::setUserAgeInBackground($store, "users/1-A", 31);
                    $session->advanced()->refresh($jerry);

                    $this->assertNotEquals($originalCv, $session->advanced()->getChangeVectorFor($jerry));
                    $this->assertEquals(31, $jerry->getAge());
                }

                $session->saveChanges();
                $processed++;
            });

            $this->assertNull($error);
            $this->assertGreaterThanOrEqual(1, $processed);
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldHandleMultipleBatches(): void
    {
        $store = $this->getDocumentStore();
        try {
            for ($i = 0; $i < 5; $i++) {
                self::storeUsers($store, ["users/" . $i . "-A" => ["User" . $i, 20 + $i]]);
            }

            $batches = 0;
            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use (&$batches) {
                foreach ($batch->getItems() as $item) {
                    $this->assertNotNull($session->load(User::class, $item->getId()));
                }
                $session->saveChanges();
                $batches++;
            }, maxDocsPerBatch: 2);

            $this->assertNull($error);
            $this->assertEquals(3, $batches);
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldDetectDeletedEntityConcurrency(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30], "users/2-A" => ["Egor", 25]]);

            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store) {
                $jerry = $session->load(User::class, "users/1-A");
                $session->load(User::class, "users/2-A");
                $session->delete($jerry);

                self::setUserAgeInBackground($store, "users/1-A", 31);
                $session->saveChanges();
            });

            $this->assertNotNull($error);
            $this->assertStringContainsString("users/1-A", $error->getMessage());
            $this->assertEquals("users/1-A", $error->getId());
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesAndNoTrackingShouldNotTrack(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30]]);

            $creationOptions = new SubscriptionCreationOptions();
            $creationOptions->setQuery("from Users");
            $workerOptions = new SubscriptionWorkerOptions($store->subscriptions()->create($creationOptions));
            $workerOptions->setCloseWhenNoDocsLeft(true);
            $worker = $store->subscriptions()->getSubscriptionWorker($workerOptions, User::class);

            $processed = 0;
            try {
                $worker->run(function (SubscriptionBatch $batch) use ($store, &$processed) {
                    $options = new SessionOptions();
                    $options->setNoTracking(true);
                    $session = $batch->openSession($options);
                    try {
                        $this->assertNotNull($session->load(User::class, "users/1-A"));
                        $this->assertFalse($session->getTrackedEntitiesHolder()->contains("users/1-A"));

                        if ($processed === 0) {
                            self::setUserAgeInBackground($store, "users/1-A", 31);
                        }
                        $session->saveChanges();
                        $processed++;
                    } finally {
                        $session->close();
                    }
                });
                $this->fail("Expected the subscription to be closed when no documents are left");
            } catch (SubscriptionClosedException $e) {
                $this->assertTrue($e->isNoDocsLeft());
            }

            $this->assertGreaterThanOrEqual(1, $processed);
        } finally {
            $store->close();
        }
    }

    public function testSubscriptionWithTrackAllEntitiesShouldTrackMissingDocuments(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::storeUsers($store, ["users/1-A" => ["Jerry", 30]]);

            $error = $this->runSubscription($store, "from Users", User::class, function (SubscriptionBatch $batch, DocumentSessionInterface $session) use ($store) {
                $this->assertNull($session->load(User::class, "users/missing-A"));
                $this->assertSame("", self::trackedEntitiesSentToServer($session->prepareForSaveChanges())["users/missing-A"] ?? null);

                $background = $store->openSession();
                try {
                    $user = new User();
                    $user->setName("Missing User");
                    $user->setAge(40);
                    $background->store($user, "users/missing-A");
                    $background->saveChanges();
                } finally {
                    $background->close();
                }

                $session->saveChanges();
            });

            $this->assertNotNull($error);
            $this->assertStringContainsString("Document 'users/missing-A' has been modified", $error->getMessage());
            $this->assertEquals("users/missing-A", $error->getId());
        } finally {
            $store->close();
        }
    }
}
