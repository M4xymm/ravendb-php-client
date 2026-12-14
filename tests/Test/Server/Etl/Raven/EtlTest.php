<?php

namespace tests\RavenDB\Test\Server\Etl\Raven;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\ConnectionStrings\PutConnectionStringOperation;
use RavenDB\Documents\Operations\ConnectionStrings\PutConnectionStringResult;
use RavenDB\Documents\Operations\Etl\AddEtlOperation;
use RavenDB\Documents\Operations\Etl\AddEtlOperationResult;
use RavenDB\Documents\Operations\Etl\RavenConnectionString;
use RavenDB\Documents\Operations\Etl\RavenEtlConfiguration;
use RavenDB\Documents\Operations\Etl\ResetEtlOperation;
use RavenDB\Documents\Operations\Etl\Transformation;
use RavenDB\Documents\Operations\Etl\UpdateEtlOperation;
use RavenDB\Documents\Operations\GetOngoingTaskInfoOperation;
use RavenDB\Documents\Operations\OngoingTasks\DeleteOngoingTaskOperation;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskState;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskType;
use RavenDB\Documents\Operations\OngoingTasks\ToggleOngoingTaskStateOperation;
use RavenDB\Exceptions\RavenException;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\ReplicationTestBase;

class EtlTest extends ReplicationTestBase
{
    public function setUp(): void
    {
        parent::setUp();

        TestRunGuard::disableTestIfLicenseNotAvailable($this);
    }

    public function testCanAddEtl(): void
    {
        $src = $this->getDocumentStore();
        try {
            $dst = $this->getDocumentStore();
            try {
                $this->insertDocument($src);
                $result = $this->createConnectionString($src, $dst);

                $this->assertNotNull($result);

                $etlConfiguration = new RavenEtlConfiguration();
                $etlConfiguration->setConnectionStringName("toDst");
                $etlConfiguration->setDisabled(false);
                $etlConfiguration->setName("etlToDst");
                $transformation = new Transformation();
                $transformation->setApplyToAllDocuments(true);
                $transformation->setName("Script #1");

                $etlConfiguration->setTransforms([$transformation]);

                $operation = new AddEtlOperation($etlConfiguration);
                $etlResult = $src->maintenance()->send($operation);

                $this->assertNotNull($etlResult);

                $this->assertGreaterThan(0, $etlResult->getRaftCommandIndex());
                $this->assertGreaterThan(0, $etlResult->getTaskId());

                $this->waitForDocumentToReplicate($dst, User::class, "users/1", 10* 1000);

                $ongoingTask = $src->maintenance()
                        ->send(new GetOngoingTaskInfoOperation($etlResult->getTaskId(), OngoingTaskType::ravenEtl()));

                $this->assertNotNull($ongoingTask);

                $this->assertEquals($etlResult->getTaskId(), $ongoingTask->getTaskId());
                $this->assertEquals(OngoingTaskType::ravenEtl(), $ongoingTask->getTaskType());
                $this->assertNotNull($ongoingTask->getResponsibleNode());
                $this->assertEquals(OngoingTaskState::enabled(), $ongoingTask->getTaskState());
                $this->assertEquals("etlToDst", $ongoingTask->getTaskName());

                $deleteResult = $src->maintenance()
                        ->send(new DeleteOngoingTaskOperation($etlResult->getTaskId(), OngoingTaskType::ravenEtl()));

                $this->assertEquals($etlResult->getTaskId(), $deleteResult->getTaskId());
            } finally {
                $dst->close();
            }
        } finally {
            $src->close();
        }
    }

    public function testCanAddEtlWithScript(): void
    {
        $src = $this->getDocumentStore();
        try {
            $dst = $this->getDocumentStore();
            try {
                $this->insertDocument($src);
                $result = $this->createConnectionString($src, $dst);

                $this->assertNotNull($result);

                $etlConfiguration = new RavenEtlConfiguration();
                $etlConfiguration->setConnectionStringName("toDst");
                $etlConfiguration->setDisabled(false);
                $etlConfiguration->setName("etlToDst");
                $transformation = new Transformation();
                $transformation->setApplyToAllDocuments(false);
                $transformation->setCollections([ "Users" ]);
                $transformation->setName("Script #1");
                $transformation->setScript("loadToUsers(this);");

                $etlConfiguration->setTransforms([ $transformation ]);

                $operation = new AddEtlOperation($etlConfiguration);
                $etlResult = $src->maintenance()->send($operation);

                $this->assertNotNull($etlResult);

                $this->assertGreaterThan(0, $etlResult->getRaftCommandIndex());

                $this->assertGreaterThan(0, $etlResult->getTaskId());

                $this->waitForDocumentToReplicate($dst, User::class, "users/1", 10* 1000);
            } finally {
                $dst->close();
            }
        } finally {
            $src->close();
        }
    }

    public function testCanUpdateEtl(): void
    {
        $src = $this->getDocumentStore();
        try {
            $dst = $this->getDocumentStore();
            try {
                $this->insertDocument($src);
                $result = $this->createConnectionString($src, $dst);

                $this->assertNotNull($result);

                $etlConfiguration = new RavenEtlConfiguration();
                $etlConfiguration->setConnectionStringName("toDst");
                $etlConfiguration->setDisabled(false);
                $etlConfiguration->setName("etlToDst");
                $transformation = new Transformation();
                $transformation->setApplyToAllDocuments(false);
                $transformation->setCollections([ "Users" ]);
                $transformation->setName("Script #1");
                $transformation->setScript("loadToUsers(this);");

                $etlConfiguration->setTransforms([ $transformation ]);

                $operation = new AddEtlOperation($etlConfiguration);
                $etlResult = $src->maintenance()->send($operation);

                $this->waitForDocumentToReplicate($dst, User::class, "users/1", 10* 1000);

                // now change ETL configuration

                $transformation->setCollections([ "Cars" ]);
                $transformation->setScript("loadToCars(this)");

                $updateResult = $src->maintenance()->send(new UpdateEtlOperation($etlResult->getTaskId(), $etlConfiguration));

                $this->assertNotNull($updateResult);

                $this->assertGreaterThan(0, $updateResult->getRaftCommandIndex());

                $this->assertGreaterThan($etlResult->getTaskId(), $updateResult->getTaskId());

                // this document shouldn't be replicated via ETL
                $session = $src->openSession();
                try {
                    $user1 = new User();
                    $user1->setName("John");
                    $session->store($user1, "users/2");
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $this->waitForDocumentToReplicate($dst, User::class, "users/2", 4000);
            } finally {
                $dst->close();
            }
        } finally {
            $src->close();
        }
    }

    public function testCanResetEtlTask(): void
    {
        $src = $this->getDocumentStore();
        try {
            $dst = $this->getDocumentStore();
            try {
                $this->insertDocument($src);
                $result = $this->createConnectionString($src, $dst);

                $this->assertNotNull($result);

                $etlConfiguration = new RavenEtlConfiguration();
                $etlConfiguration->setConnectionStringName("toDst");
                $etlConfiguration->setDisabled(false);
                $etlConfiguration->setName("etlToDst");
                $transformation = new Transformation();
                $transformation->setApplyToAllDocuments(true);
                $transformation->setName("Script Q&A");

                $etlConfiguration->setTransforms([ $transformation ]);

                $operation = new AddEtlOperation($etlConfiguration);
                $etlResult = $src->maintenance()->send($operation);

                $this->assertNotNull($etlResult);

                $this->assertGreaterThan(0, $etlResult->getRaftCommandIndex());

                $this->assertGreaterThan(0, $etlResult->getTaskId());

                $this->waitForDocumentToReplicate($dst, User::class, "users/1", 10* 1000);

                $session = $dst->openSession();
                try {
                    $session->delete("users/1");
                } finally {
                    $session->close();
                }

                $src->maintenance()->send(new ResetEtlOperation("etlToDst", "Script Q&A"));

                // etl was reset - waiting again for users/1 doc
                $this->waitForDocumentToReplicate($dst, User::class, "users/1", 10* 1000);
            } finally {
                $dst->close();
            }
        } finally {
            $src->close();
        }
    }

    public function testCanDeleteEtl(): void
    {
        $store = $this->getDocumentStore("t12_etl_delete");
        try {
            $result = $this->addEtlToNorthwind($store, $this->etlConfiguration([self::transformation("S1", ["Users"])]));

            $store->maintenance()->send(new DeleteOngoingTaskOperation($result->getTaskId(), OngoingTaskType::ravenEtl()));

            $this->assertNull($store->maintenance()->send(new GetOngoingTaskInfoOperation($result->getTaskId(), OngoingTaskType::ravenEtl())));
        } finally {
            $store->close();
        }
    }

    public function testCanUpdateEtlTransformationState(): void
    {
        $store = $this->getDocumentStore("t12_etl_update");
        try {
            $configuration = $this->etlConfiguration([self::transformation("S1", ["Users"]), self::transformation("S2", ["Users"])]);
            $result = $this->addEtlToNorthwind($store, $configuration);

            $configuration->getTransforms()[0]->setDisabled(true);

            $update = $store->maintenance()->send(new UpdateEtlOperation($result->getTaskId(), $configuration));

            $ongoingTask = $store->maintenance()->send(new GetOngoingTaskInfoOperation($update->getTaskId(), OngoingTaskType::ravenEtl()));
            $this->assertEquals(OngoingTaskState::partiallyEnabled(), $ongoingTask->getTaskState());
        } finally {
            $store->close();
        }
    }

    public function testCanDisableEtl(): void
    {
        $store = $this->getDocumentStore("t12_etl_disable");
        try {
            $result = $this->addEtlToNorthwind($store, $this->etlConfiguration([self::transformation("S1", ["Users"])]));

            $toggleResult = $store->maintenance()->send(new ToggleOngoingTaskStateOperation($result->getTaskId(), OngoingTaskType::ravenEtl(), true));
            $this->assertNotNull($toggleResult);
            $this->assertGreaterThan(0, $toggleResult->getRaftCommandIndex());
            $this->assertGreaterThan(0, $toggleResult->getTaskId());

            $ongoingTask = $store->maintenance()->send(new GetOngoingTaskInfoOperation($result->getTaskId(), OngoingTaskType::ravenEtl()));
            $this->assertEquals(OngoingTaskState::disabled(), $ongoingTask->getTaskState());
        } finally {
            $store->close();
        }
    }

    public function testErrorIfScriptDoesNotContainAnyLoadToMethodAndIsNotEmpty(): void
    {
        $script = "
            this.Name = 'aaa';

            function deleteDocumentsOfUsersBehavior(docId) {
                return false;
            }
        ";

        $this->assertAddEtlFails(
            $this->etlConfiguration([self::transformation("test", ["Users"], $script)]),
            "No `loadTo<CollectionName>()` method call found in 'test' script"
        );
    }

    public function testCanPutSpaceAfterLoadToMethodInScript(): void
    {
        $transformation = self::transformation("test", ["Users"], "loadToUsers (this);");

        $store = $this->getDocumentStore("t12_etl_load_to_space");
        try {
            $result = $this->addEtlToNorthwind($store, $this->etlConfiguration([$transformation]));
            $this->assertGreaterThan(0, $result->getTaskId());
        } finally {
            $store->close();
        }

        $this->assertEquals(["Users"], $transformation->getCollectionsFromScript());
    }

    public function testErrorIfScriptDoesNotContainAnyLoadToMethod(): void
    {
        $this->assertAddEtlFails(
            $this->etlConfiguration([self::transformation("test", ["Users"], "this.Name = 'aaa';")]),
            "No `loadTo<CollectionName>()` method call found in 'test' script"
        );
    }

    public function testErrorIfLoadCounterBehaviorFunctionDoesNotMatchAnyCollectionThatScriptAppliesTo(): void
    {
        $script = "
loadToUsers(this);

function loadCountersOfPeopleBehavior(docId, counter)
{
    return true;
}

function loadCountersOfCustomersBehavior(docId, counter)
{
    return true;
}
";

        $this->assertAddEtlFails(
            $this->etlConfiguration([self::transformation("test", ["Users", "Customers"], $script)]),
            "There is 'loadCountersOfPeopleBehavior' function defined in 'test' script while the processed collections ('Users', 'Customers') doesn't include 'People'. " .
            "loadCountersOf<CollectionName>Behavior() function is meant to be defined only for counters of docs from collections that " .
            "are loaded to the same collection on a destination side"
        );
    }

    public function testShouldThrowWhenTransformsIsEmpty(): void
    {
        $this->assertAddEtlFails($this->etlConfiguration([]), "'Transforms' list cannot be empty.");
    }

    public function testShouldPassWhenTransformsIsNotEmpty(): void
    {
        $store = $this->getDocumentStore("t12_etl_transforms_not_empty");
        try {
            $result = $this->addEtlToNorthwind($store, $this->etlConfiguration([self::transformation("S1", ["Users"])]));
            $this->assertGreaterThan(0, $result->getTaskId());
        } finally {
            $store->close();
        }
    }

    public function testErrorIfScriptHasBothApplyToAllDocumentsAndCollectionsSpecified(): void
    {
        $transformation = self::transformation("test", ["Users"]);
        $transformation->setApplyToAllDocuments(true);

        $this->assertAddEtlFails(
            $this->etlConfiguration([$transformation]),
            "Collections cannot be specified when ApplyToAllDocuments is set. Script name: 'test'"
        );
    }

    private function assertAddEtlFails(RavenEtlConfiguration $configuration, string $expectedError): void
    {
        $store = $this->getDocumentStore("t12_etl_validation");
        try {
            $this->addEtlToNorthwind($store, $configuration);
            $this->fail("Expected AddEtlOperation to fail with: " . $expectedError);
        } catch (RavenException $exception) {
            $this->assertStringContainsString($expectedError, $exception->getMessage());
        } finally {
            $store->close();
        }
    }

    private function addEtlToNorthwind(DocumentStoreInterface $store, RavenEtlConfiguration $configuration): AddEtlOperationResult
    {
        $connectionString = new RavenConnectionString();
        $connectionString->setName("test");
        $connectionString->setTopologyDiscoveryUrls(["http://127.0.0.1:8080"]);
        $connectionString->setDatabase("Northwind");
        $store->maintenance()->send(new PutConnectionStringOperation($connectionString));

        return $store->maintenance()->send(new AddEtlOperation($configuration));
    }

    private function etlConfiguration(array $transforms): RavenEtlConfiguration
    {
        $configuration = new RavenEtlConfiguration();
        $configuration->setConnectionStringName("test");
        $configuration->setName("aaa");
        $configuration->setTransforms($transforms);

        return $configuration;
    }

    private static function transformation(string $name, array $collections, ?string $script = null): Transformation
    {
        $transformation = new Transformation();
        $transformation->setName($name);
        $transformation->setCollections($collections);
        $transformation->setScript($script);

        return $transformation;
    }

    private function createConnectionString(DocumentStoreInterface $src, DocumentStoreInterface $dst): PutConnectionStringResult
    {
        $toDstLink = new RavenConnectionString();
        $toDstLink->setDatabase($dst->getDatabase());
        $toDstLink->setTopologyDiscoveryUrls($dst->getUrls());
        $toDstLink->setName("toDst");

        return $src->maintenance()->send(new PutConnectionStringOperation($toDstLink));
    }

    private function insertDocument(DocumentStoreInterface $src): void
    {
        $session = $src->openSession();
        try {
            $user1 = new User();
            $user1->setName("Marcin");
            $session->store($user1, "users/1");
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
