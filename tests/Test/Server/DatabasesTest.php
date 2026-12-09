<?php

namespace tests\RavenDB\Test\Server;

use Exception;
use RavenDB\Documents\Indexes\AutoIndexDefinition;
use RavenDB\Documents\Indexes\AutoIndexFieldOptions;
use RavenDB\Documents\Operations\ToggleDatabasesStateOperation;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\DatabaseRecordWithEtag;
use RavenDB\ServerWide\GetDatabaseRecordOperation;
use RavenDB\ServerWide\Operations\AddDatabaseNodeOperation;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use tests\RavenDB\Infrastructure\Graph\Genre;
use tests\RavenDB\RemoteTestBase;
use Throwable;

class DatabasesTest extends RemoteTestBase
{
    public function testUpdatingDatabaseRecordKeepsSectionsReadFromServer(): void
    {
        $store = $this->getDocumentStore();
        $name = $store->getDatabase() . "_record";
        try {
            $expiration = new \RavenDB\Documents\Operations\Expiration\ExpirationConfiguration();
            $expiration->setDeleteFrequencyInSec(200000);
            $expiration->setMaxItemsToProcess(1234);

            $dbRecord = new DatabaseRecord($name);
            $dbRecord->setSettings(["Indexing.MapTimeoutInSec" => "77"]);
            $dbRecord->setExpiration($expiration);
            $dbRecord->setUnusedDatabaseIds(["abcdefghijklmnopqrstuv"]);
            $dbRecord->setRavenConnectionStrings([
                "raven" => ["Name" => "raven", "Database" => "other", "TopologyDiscoveryUrls" => ["http://localhost:9999"], "Type" => "Raven"]
            ]);
            $dbRecord->setQueueConnectionStrings([
                "kafka" => [
                    "Name" => "kafka",
                    "BrokerType" => "Kafka",
                    "KafkaConnectionSettings" => ["BootstrapServers" => "localhost:9092", "ConnectionOptions" => new \stdClass()],
                    "Type" => "Queue"
                ]
            ]);
            $store->maintenance()->server()->send(new CreateDatabaseOperation($dbRecord));

            /** @var DatabaseRecordWithEtag $record */
            $record = $store->maintenance()->server()->send(new GetDatabaseRecordOperation($name));
            $record->setSettings(["Indexing.MapTimeoutInSec" => "88"]);
            $store->maintenance()->server()->send(new class($record) implements \RavenDB\ServerWide\Operations\ServerOperationInterface {
                public function __construct(private readonly DatabaseRecordWithEtag $record)
                {
                }

                public function getCommand(
                    \RavenDB\Documents\Conventions\DocumentConventions $conventions
                ): \RavenDB\Http\RavenCommand
                {
                    return new \RavenDB\ServerWide\Operations\CreateDatabaseCommand($conventions, $this->record, 1, $this->record->getEtag());
                }
            });

            /** @var DatabaseRecordWithEtag $updated */
            $updated = $store->maintenance()->server()->send(new GetDatabaseRecordOperation($name));
            $this->assertSame("88", $updated->getSettings()["Indexing.MapTimeoutInSec"]);
            $this->assertSame(200000, $updated->getExpiration()->getDeleteFrequencyInSec());
            $this->assertSame(1234, $updated->getExpiration()->getMaxItemsToProcess());
            $this->assertSame(["abcdefghijklmnopqrstuv"], $updated->getUnusedDatabaseIds());
            $this->assertSame("other", $updated->getRavenConnectionStrings()["raven"]["Database"]);
            $this->assertSame(
                "localhost:9092",
                $updated->getQueueConnectionStrings()["kafka"]["KafkaConnectionSettings"]["BootstrapServers"]
            );
            $this->assertEquals($record->getSupportedFeatures(), $updated->getSupportedFeatures());
        } finally {
            $store->maintenance()->server()->send(new DeleteDatabasesOperation($name, true));
            $store->close();
        }
    }

    public function testCanDisableAndEnableDatabase(): void
    {
        $store = $this->getDocumentStore();
        try {
            $dbRecord = new DatabaseRecord("enableDisable");
            $dbRecord->setSettings(["Indexing.MapTimeoutInSec" => "77"]);
            $databaseOperation = new CreateDatabaseOperation($dbRecord);
            $store->maintenance()->server()->send($databaseOperation);

            $toggleResult = $store->maintenance()->server()->send(
                    new ToggleDatabasesStateOperation("enableDisable", true));

            $this->assertNotNull($toggleResult);

            $this->assertNotNull($toggleResult->getName());

            $disabledDatabaseRecord = $store->maintenance()->server()->send(new GetDatabaseRecordOperation("enableDisable"));

            $this->assertTrue($disabledDatabaseRecord->isDisabled());
            $this->assertSame("77", $disabledDatabaseRecord->getSettings()["Indexing.MapTimeoutInSec"] ?? null);

            // now enable database

            $toggleResult = $store->maintenance()->server()->send(
                    new ToggleDatabasesStateOperation("enableDisable", false));
            $this->assertNotNull($toggleResult);

            $this->assertNotNull($toggleResult->getName());

            $enabledDatabaseRecord = $store->maintenance()->server()->send(new GetDatabaseRecordOperation("enableDisable"));

            $this->assertFalse($enabledDatabaseRecord->isDisabled());
        } finally {
            $deleteDatabase = new DeleteDatabasesOperation("enableDisable");
            $store->maintenance()->server()->send($deleteDatabase);

            $store->close();
        }
    }

    public function testCanAddNode(): void
    {
        $store = $this->getDocumentStore();
        try {
            try {
                $send = $store->maintenance()->server()->send(new AddDatabaseNodeOperation($store->getDatabase()));

                throw new Exception('It should throw exception before reaching this code');
            } catch (Throwable $exception) {
                $this->assertStringContainsString("Can't add node", $exception->getMessage());
            }
        } finally {
            $store->close();
        }
    }

    public function testCanGetInfoAutoIndexInfo(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->samples->createMoviesData($store);

            $session = $store->openSession();
            try {
                $session->query(Genre::class)
                        ->whereEquals("name", "Fantasy")
                        ->toList();
            } finally {
                $session->close();
            }

            /** @var DatabaseRecordWithEtag $record */
            $record = $store->maintenance()->server()
                    ->send(new GetDatabaseRecordOperation($store->getDatabase()));

            $this->assertCount(1, $record->getAutoIndexes());

            $this->assertArrayHasKey("Auto/Genres/Byname", $record->getAutoIndexes());

            /** @var AutoIndexDefinition $autoIndexDefinition */
            $autoIndexDefinition = $record->getAutoIndexes()["Auto/Genres/Byname"];
            $this->assertNotNull($autoIndexDefinition);

            $this->assertTrue($autoIndexDefinition->getType()->isAutoMap());
            $this->assertEquals("Auto/Genres/Byname", $autoIndexDefinition->getName());
            $this->assertTrue($autoIndexDefinition->getPriority()->isNormal());
            $this->assertEquals("Genres", $autoIndexDefinition->getCollection());
            $this->assertCount(1, $autoIndexDefinition->getMapFields());
            $this->assertCount(0, $autoIndexDefinition->getGroupByFields());

            /** @var AutoIndexFieldOptions $fieldOptions */
            $fieldOptions = $autoIndexDefinition->getMapFields()["name"];
            $this->assertTrue($fieldOptions->getStorage()->isNo());
            $this->assertTrue($fieldOptions->getIndexing()->isDefault());
            $this->assertTrue($fieldOptions->getAggregation()->isNone());

            $this->assertNull($fieldOptions->getSpatial());
            $this->assertTrue($fieldOptions->getGroupByArrayBehavior()->isNotApplicable());

            $this->assertFalse($fieldOptions->getSuggestions());
            $this->assertFalse($fieldOptions->isNameQuoted());
        } finally {
            $store->close();
        }
    }
}
