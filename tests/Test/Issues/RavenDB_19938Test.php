<?php

namespace tests\RavenDB\Test\Issues;

use Closure;
use RavenDB\Documents\Indexes\Analysis\AnalyzerDefinition;
use RavenDB\Documents\Operations\Configuration\ClientConfiguration;
use RavenDB\Documents\Operations\Etl\RavenConnectionString;
use RavenDB\Documents\Operations\Expiration\ExpirationConfiguration;
use RavenDB\Documents\Operations\Refresh\RefreshConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesConfiguration;
use RavenDB\Documents\Queries\Sorting\SorterDefinition;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\DatabaseRecordWithEtag;
use RavenDB\ServerWide\DatabaseTopology;
use RavenDB\Exceptions\IllegalStateException;
use RavenDB\Exceptions\RavenException;
use RavenDB\ServerWide\DocumentsCompressionConfiguration;
use RavenDB\ServerWide\GetDatabaseRecordOperation;
use RavenDB\ServerWide\OrchestratorTopology;
use RavenDB\ServerWide\Operations\AddDatabaseNodeOperation;
use RavenDB\ServerWide\Operations\BackupConfigurationBuilderInterface;
use RavenDB\ServerWide\Operations\ConnectionStringConfigurationBuilderInterface;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DatabaseRecordBuilder;
use RavenDB\ServerWide\Operations\DatabasePutResult;
use RavenDB\ServerWide\Operations\DatabaseRecordBuilderInitializerInterface;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use RavenDB\ServerWide\Operations\ModifyDatabaseTopologyOperation;
use RavenDB\ServerWide\Operations\OrchestratorTopologyConfigurationBuilderInterface;
use RavenDB\ServerWide\Operations\PromoteDatabaseNodeOperation;
use RavenDB\ServerWide\Operations\ShardedTopologyConfigurationBuilderInterface;
use RavenDB\ServerWide\Operations\ShardTopologyConfigurationBuilderInterface;
use RavenDB\ServerWide\Operations\TopologyConfigurationBuilderInterface;
use RavenDB\Type\Duration;
use RavenDB\Type\StringArray;
use RavenDB\Type\StringList;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19938Test extends RemoteTestBase
{
    public function testCanCreateDatabaseViaBuilder(): void
    {
        $store = $this->getDocumentStore();
        $name = $store->getDatabase() . "_builder";
        try {
            $connectionString = new RavenConnectionString();
            $connectionString->setName("raven");
            $connectionString->setDatabase("other");
            $connectionString->setTopologyDiscoveryUrls(["http://localhost:9999"]);

            $store->maintenance()->server()->send(new CreateDatabaseOperation(fn(DatabaseRecordBuilderInitializerInterface $builder) => $builder
                ->regular($name)
                ->withConnectionStrings(fn(ConnectionStringConfigurationBuilderInterface $connectionStrings) => $connectionStrings
                    ->addRavenConnectionString($connectionString))
            ));

            /** @var DatabaseRecordWithEtag $record */
            $record = $store->maintenance()->server()->send(new GetDatabaseRecordOperation($name));
            $this->assertSame($name, $record->getDatabaseName());
            $this->assertSame("other", $record->getRavenConnectionStrings()["raven"]["Database"]);
            $this->assertSame(["http://localhost:9999"], $record->getRavenConnectionStrings()["raven"]["TopologyDiscoveryUrls"]);
        } finally {
            $store->maintenance()->server()->send(new DeleteDatabasesOperation($name, true));
            $store->close();
        }
    }

    public function testCanCreateShardedDatabaseViaBuilderAndManageShardNodes(): void
    {
        $store = $this->getDocumentStore();
        $name = $store->getDatabase() . "_sharded";
        $server = $store->maintenance()->server();
        try {
            /** @var DatabasePutResult $putResult */
            $putResult = $server->send(new CreateDatabaseOperation(fn(DatabaseRecordBuilderInitializerInterface $builder) => $builder
                ->sharded($name, fn(ShardedTopologyConfigurationBuilderInterface $topology) => $topology
                    ->addShard(0, new DatabaseTopology())
                    ->addShard(1, new DatabaseTopology()))
            ));
            $this->assertTrue($putResult->isShardsDefined());

            /** @var DatabaseRecordWithEtag $record */
            $record = $server->send(new GetDatabaseRecordOperation($name));
            $this->assertTrue($record->isSharded());
            $this->assertCount(2, $record->getSharding()->getShards());

            $shardTopology = $record->getSharding()->getShards()[0];
            $node = $shardTopology->getMembers()[0];

            $modifyResult = $server->send(new ModifyDatabaseTopologyOperation($name, $shardTopology, 0));
            $this->assertGreaterThan(0, $modifyResult->getRaftCommandIndex());

            $promoteResult = $server->send(new PromoteDatabaseNodeOperation($name, $node, 0));
            $this->assertGreaterThan(0, $promoteResult->getRaftCommandIndex());

            try {
                $server->send(new AddDatabaseNodeOperation($name, $node, 0));
                $this->fail("Expected the server to reject a node that already hosts the shard");
            } catch (RavenException $e) {
                $this->assertStringContainsString("Can't add node", $e->getMessage());
            }
        } finally {
            $server->send(new DeleteDatabasesOperation($name, true));
            $store->close();
        }
    }

    public function testSharded(): void
    {
        $topology = new DatabaseTopology();
        $topology->setMembers(StringList::fromArray(["B", "C"]));
        $record = $this->createDatabaseRecord(fn($builder) => $builder->sharded("DB1", fn(ShardedTopologyConfigurationBuilderInterface $sharded) => $sharded
            ->addShard(0, fn(ShardTopologyConfigurationBuilderInterface $shard) => $shard->addNode("A"))
            ->addShard(1, $topology)
            ->addShard(2, fn(ShardTopologyConfigurationBuilderInterface $shard) => $shard->addNode("C")->addNode("A"))));

        $shards = $record->getSharding()->getShards();
        $this->assertSame("DB1", $record->getDatabaseName());
        $this->assertSame(["A"], $shards[0]->getMembers()->getArrayCopy());
        $this->assertSame(["B", "C"], $shards[1]->getMembers()->getArrayCopy());
        $this->assertSame(["C", "A"], $shards[2]->getMembers()->getArrayCopy());
        $this->assertNull($record->getTopology());

        $orchestrator = new OrchestratorTopology();
        $orchestrator->setMembers(StringList::fromArray(["A"]));
        $record = $this->createDatabaseRecord(fn($builder) => $builder->sharded("DB1", fn(ShardedTopologyConfigurationBuilderInterface $sharded) => $sharded
            ->orchestrator($orchestrator)
            ->addShard(1, new DatabaseTopology())));
        $this->assertSame(["A"], $record->getSharding()->getOrchestrator()->getTopology()->getMembers()->getArrayCopy());

        $record = $this->createDatabaseRecord(fn($builder) => $builder->sharded("DB1", fn(ShardedTopologyConfigurationBuilderInterface $sharded) => $sharded
            ->orchestrator(fn(OrchestratorTopologyConfigurationBuilderInterface $orchestrator) => $orchestrator->addNode("B")->addNode("C"))
            ->addShard(1, new DatabaseTopology())));
        $this->assertSame(["B", "C"], $record->getSharding()->getOrchestrator()->getTopology()->getMembers()->getArrayCopy());
        $this->assertEmpty($record->getSharding()->getShards()[1]->getMembers());

        try {
            $this->createDatabaseRecord(fn($builder) => $builder->sharded("DB1", fn(ShardedTopologyConfigurationBuilderInterface $sharded) => $sharded
                ->orchestrator($orchestrator)));
            $this->fail("Expected a sharded record without shards to be rejected");
        } catch (IllegalStateException $e) {
            $this->assertSame("At least one shard is required. Use 'AddShard' to add a shard to the topology.", $e->getMessage());
        }
    }

    public function testRegular(): void
    {
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1"));
        $this->assertSame("DB1", $record->getDatabaseName());

        $topology = new DatabaseTopology();
        $topology->setMembers(StringList::fromArray(["A"]));
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->withTopology($topology));
        $this->assertSame(["A"], $record->getTopology()->getMembers()->getArrayCopy());

        $record = $this->createDatabaseRecord(fn($builder) => $builder
            ->regular("DB1")
            ->withTopology(fn(TopologyConfigurationBuilderInterface $topology) => $topology
                ->addNode("B")
                ->addNode("C")));
        $this->assertSame(["B", "C"], $record->getTopology()->getMembers()->getArrayCopy());

        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->withReplicationFactor(3));
        $this->assertEmpty($record->getTopology()->getMembers());
        $this->assertSame(3, $record->getTopology()->getReplicationFactor());

        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->disabled());
        $this->assertTrue($record->isDisabled());

        $client = new ClientConfiguration();
        $client->setIdentityPartsSeparator("z");
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureClient($client));
        $this->assertSame("z", $record->getClient()->getIdentityPartsSeparator());

        $compression = new DocumentsCompressionConfiguration();
        $compression->setCollections(StringArray::fromArray(["Orders"]));
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureDocumentsCompression($compression));
        $this->assertSame(["Orders"], $record->getDocumentsCompression()->getCollections()->getArrayCopy());

        $expiration = new ExpirationConfiguration();
        $expiration->setDeleteFrequencyInSec(777);
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureExpiration($expiration));
        $this->assertSame(777, $record->getExpiration()->getDeleteFrequencyInSec());

        $refresh = new RefreshConfiguration();
        $refresh->setRefreshFrequencyInSec(333);
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureRefresh($refresh));
        $this->assertSame(333, $record->getRefresh()->getRefreshFrequencyInSec());

        $defaultRevisions = new RevisionsCollectionConfiguration();
        $defaultRevisions->setDisabled(true);
        $revisions = new RevisionsConfiguration();
        $revisions->setDefaultConfig($defaultRevisions);
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureRevisions($revisions));
        $this->assertTrue($record->getRevisions()->getDefaultConfig()->isDisabled());

        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureRevisionsBin(["MinimumEntriesAgeToKeepInMin" => 5]));
        $this->assertSame(5, $record->getRevisionsBin()["MinimumEntriesAgeToKeepInMin"]);

        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureStudio(["Environment" => "Production"]));
        $this->assertSame("Production", $record->getStudio()["Environment"]);

        $timeSeries = new TimeSeriesConfiguration();
        $timeSeries->setPolicyCheckFrequency(Duration::ofSeconds(555));
        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->configureTimeSeries($timeSeries));
        $this->assertEquals(555, $record->getTimeSeries()->getPolicyCheckFrequency()->getSeconds());

        $record = $this->createDatabaseRecord(fn($builder) => $builder
            ->regular("DB1")
            ->withAnalyzers($this->analyzer("A1"))
            ->withAnalyzers($this->analyzer("A2")));
        $this->assertCount(2, $record->getAnalyzers());

        $record = $this->createDatabaseRecord(fn($builder) => $builder
            ->regular("DB1")
            ->withSorters($this->sorter("S1"))
            ->withSorters($this->sorter("A2")));
        $this->assertCount(2, $record->getSorters());
        $this->assertTrue($record->getSorters()->offsetExists("S1"));

        $record = $this->createDatabaseRecord(fn($builder) => $builder->regular("DB1")->encrypted());
        $this->assertTrue($record->isEncrypted());

        $record = $this->createDatabaseRecord(fn($builder) => $builder
            ->regular("DB1")
            ->withBackups(fn(BackupConfigurationBuilderInterface $backups) => $backups->addPeriodicBackup(["Disabled" => true])));
        $this->assertCount(1, $record->getPeriodicBackups());
    }

    private function createDatabaseRecord(Closure $builder): DatabaseRecord
    {
        $instance = DatabaseRecordBuilder::create();
        $builder($instance);
        return $instance->toDatabaseRecord();
    }

    private function analyzer(string $name): AnalyzerDefinition
    {
        $analyzer = new AnalyzerDefinition();
        $analyzer->setName($name);
        return $analyzer;
    }

    private function sorter(string $name): SorterDefinition
    {
        $sorter = new SorterDefinition();
        $sorter->setName($name);
        return $sorter;
    }
}
