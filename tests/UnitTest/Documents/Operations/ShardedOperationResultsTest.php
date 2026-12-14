<?php

namespace tests\RavenDB\UnitTest\Documents\Operations;

use PHPUnit\Framework\TestCase;
use RavenDB\Documents\Operations\Backups\BackupResult;
use RavenDB\Documents\Operations\Backups\RestoreBackupConfiguration;
use RavenDB\Documents\Operations\Backups\ShardedBackupProgress;
use RavenDB\Documents\Operations\Backups\ShardedBackupResult;
use RavenDB\Documents\Operations\Backups\Sharding\ShardedRestoreSettings;
use RavenDB\Documents\Operations\Backups\Sharding\SingleShardRestoreSetting;
use RavenDB\Documents\Operations\Backups\ShardNodeBackupResult;
use RavenDB\Documents\Operations\OperationState;
use RavenDB\Documents\Smuggler\Counts;
use RavenDB\Documents\Smuggler\CountsWithSkippedCountAndLastEtagAndAttachments;
use RavenDB\Documents\Smuggler\ShardedSmugglerProgress;
use RavenDB\Documents\Smuggler\ShardedSmugglerResult;
use RavenDB\Documents\Smuggler\ShardNodeSmugglerResult;
use RavenDB\Documents\Smuggler\SmugglerResult;
use RavenDB\Http\ServerNode;
use RavenDB\ServerWide\Operations\RestoreBackupCommand;
use RavenDB\ServerWide\Operations\RestoreResult;

class ShardedOperationResultsTest extends TestCase
{
    private static function smugglerResultJson(string $type, int $documents, string $message): array
    {
        return [
            '$type' => $type,
            'Messages' => [$message],
            'Elapsed' => '00:00:01.2345678',
            'Documents' => ['Processed' => true, 'ReadCount' => $documents, 'ErroredCount' => 0, 'SkippedCount' => 0, 'LastEtag' => 10],
            'Indexes' => ['Processed' => true, 'ReadCount' => 1, 'ErroredCount' => 0],
        ];
    }

    public function testOperationStateParsesShardedSmugglerResult(): void
    {
        $state = OperationState::fromArray([
            'Status' => 'Completed',
            'Result' => [
                '$type' => 'Raven.Client.Documents.Smuggler.ShardedSmugglerResult, Raven.Client',
                'Results' => [
                    [
                        '$type' => 'Raven.Client.Documents.Smuggler.ShardNodeSmugglerResult, Raven.Client',
                        'ShardNumber' => 0,
                        'NodeTag' => 'A',
                        'Result' => self::smugglerResultJson('Raven.Client.Documents.Smuggler.SmugglerResult, Raven.Client', 3, 'shard 0 done'),
                    ],
                    [
                        '$type' => 'Raven.Client.Documents.Smuggler.ShardNodeSmugglerResult, Raven.Client',
                        'ShardNumber' => 1,
                        'NodeTag' => 'B',
                        'Result' => self::smugglerResultJson('Raven.Client.Documents.Smuggler.SmugglerResult, Raven.Client', 4, 'shard 1 done'),
                    ],
                ],
            ],
        ]);

        $result = $state->getResult();
        $this->assertInstanceOf(ShardedSmugglerResult::class, $result);
        $this->assertTrue($result->isShouldPersist());
        $this->assertCount(2, $result->getResults());

        $second = $result->getResults()[1];
        $this->assertInstanceOf(ShardNodeSmugglerResult::class, $second);
        $this->assertSame(1, $second->getShardNumber());
        $this->assertSame('B', $second->getNodeTag());
        $this->assertInstanceOf(SmugglerResult::class, $second->getResult());
        $this->assertSame(4, $second->getResult()->getDocuments()->getReadCount());
        $this->assertSame('shard 1 done', $second->getResult()->getMessage());

        $this->assertSame(1, $result->toJson()['Results'][1]['ShardNumber']);
    }

    public function testOperationStateParsesShardedBackupResult(): void
    {
        $nodeResult = self::smugglerResultJson('Raven.Client.Documents.Operations.Backups.BackupResult, Raven.Client', 7, 'backup done');
        $nodeResult['LocalBackup'] = ['BackupDirectory' => '/backups/shard-2', 'TempFolderUsed' => false];

        $state = OperationState::fromArray([
            'Status' => 'Completed',
            'Result' => [
                '$type' => 'Raven.Client.Documents.Operations.Backups.ShardedBackupResult, Raven.Client',
                'Results' => [
                    [
                        '$type' => 'Raven.Client.Documents.Operations.Backups.ShardNodeBackupResult, Raven.Client',
                        'ShardNumber' => 2,
                        'NodeTag' => 'C',
                        'Result' => $nodeResult,
                    ],
                ],
            ],
        ]);

        $result = $state->getResult();
        $this->assertInstanceOf(ShardedBackupResult::class, $result);
        $this->assertFalse($result->isShouldPersist());

        $node = $result->getResults()[0];
        $this->assertInstanceOf(ShardNodeBackupResult::class, $node);
        $this->assertSame(2, $node->getShardNumber());
        $this->assertSame('C', $node->getNodeTag());
        $this->assertInstanceOf(BackupResult::class, $node->getResult());
        $this->assertSame(7, $node->getResult()->getDocuments()->getReadCount());
        $this->assertSame('/backups/shard-2', $node->getResult()->getLocalBackup()->getBackupDirectory());
    }

    public function testOperationStateParsesShardedProgress(): void
    {
        $smuggler = OperationState::fromArray([
            'Status' => 'InProgress',
            'Progress' => [
                '$type' => 'Raven.Client.Documents.Smuggler.ShardedSmugglerProgress, Raven.Client',
                'ShardNumber' => 1,
                'NodeTag' => 'B',
                'Documents' => ['Processed' => false, 'ReadCount' => 12, 'ErroredCount' => 0, 'SkippedCount' => 0, 'LastEtag' => 12],
            ],
        ])->getProgress();

        $this->assertInstanceOf(ShardedSmugglerProgress::class, $smuggler);
        $this->assertSame(1, $smuggler->getShardNumber());
        $this->assertSame('B', $smuggler->getNodeTag());
        $this->assertSame(12, $smuggler->getDocuments()->getReadCount());

        $backup = OperationState::fromArray([
            'Status' => 'InProgress',
            'Progress' => [
                '$type' => 'Raven.Client.Documents.Operations.Backups.ShardedBackupProgress, Raven.Client',
                'ShardNumber' => 0,
                'NodeTag' => 'A',
                'SnapshotBackup' => ['Processed' => true, 'ReadCount' => 1, 'ErroredCount' => 0],
            ],
        ])->getProgress();

        $this->assertInstanceOf(ShardedBackupProgress::class, $backup);
        $this->assertSame('A', $backup->getNodeTag());
        $this->assertTrue($backup->getSnapshotBackup()->isProcessed());
    }

    public function testShardedProgressFillCopiesShardProgress(): void
    {
        $documents = new CountsWithSkippedCountAndLastEtagAndAttachments();
        $documents->setReadCount(9);
        $snapshot = new Counts();
        $snapshot->setReadCount(1);

        $shardResult = new BackupResult();
        $shardResult->setDocuments($documents);
        $shardResult->setSnapshotBackup($snapshot);
        $shardProgress = $shardResult->getProgress();

        $progress = new ShardedBackupProgress();
        $progress->fill($shardProgress, 3, 'C');

        $this->assertSame(3, $progress->getShardNumber());
        $this->assertSame('C', $progress->getNodeTag());
        $this->assertSame(9, $progress->getDocuments()->getReadCount());
        $this->assertSame(1, $progress->getSnapshotBackup()->getReadCount());
    }

    public function testOperationStateParsesSmugglerBackupAndRestoreResults(): void
    {
        $expected = [
            'Raven.Client.Documents.Smuggler.SmugglerResult, Raven.Client' => SmugglerResult::class,
            'Raven.Client.Documents.Operations.Backups.BackupResult, Raven.Client' => BackupResult::class,
            'Raven.Client.ServerWide.Operations.RestoreResult, Raven.Client' => RestoreResult::class,
        ];

        foreach ($expected as $type => $class) {
            $result = OperationState::fromArray([
                'Status' => 'Completed',
                'Result' => self::smugglerResultJson($type, 5, 'done'),
            ])->getResult();

            $this->assertInstanceOf($class, $result, $type);
            $this->assertSame(5, $result->getDocuments()->getReadCount(), $type);
            $this->assertSame('done', $result->getMessage(), $type);
        }
    }

    public function testRestoreConfigurationSerializesShardRestoreSettingsLikeCSharp(): void
    {
        $shards = [];
        foreach (['A', 'B'] as $shardNumber => $nodeTag) {
            $setting = new SingleShardRestoreSetting();
            $setting->setShardNumber($shardNumber);
            $setting->setNodeTag($nodeTag);
            $setting->setFolderName('/backups/shard-' . $shardNumber);
            $shards[$shardNumber] = $setting;
        }
        $shards[1]->setLastFileNameToRestore('2026-12-14-10-00-00.ravendb-full-backup');

        $settings = new ShardedRestoreSettings();
        $settings->setShards($shards);

        $configuration = new RestoreBackupConfiguration();
        $configuration->setDatabaseName('restored');
        $configuration->setShardRestoreSettings($settings);

        $json = json_encode(self::restoreRequestBody($configuration));

        $this->assertStringContainsString(
            '"ShardRestoreSettings":{"Shards":{'
            . '"0":{"ShardNumber":0,"NodeTag":"A","FolderName":"\/backups\/shard-0","LastFileNameToRestore":null},'
            . '"1":{"ShardNumber":1,"NodeTag":"B","FolderName":"\/backups\/shard-1","LastFileNameToRestore":"2026-12-14-10-00-00.ravendb-full-backup"}'
            . '}}',
            $json
        );

        $clone = clone $configuration;
        $clone->getShardRestoreSettings()->getShards()[0]->setNodeTag('C');
        $this->assertSame('A', $configuration->getShardRestoreSettings()->getShards()[0]->getNodeTag());

        $this->assertArrayHasKey('ShardRestoreSettings', self::restoreRequestBody(new RestoreBackupConfiguration()));
        $this->assertNull(self::restoreRequestBody(new RestoreBackupConfiguration())['ShardRestoreSettings']);
    }

    private static function restoreRequestBody(RestoreBackupConfiguration $configuration): array
    {
        $node = new ServerNode();
        $node->setUrl('http://localhost:8080');

        return (new RestoreBackupCommand($configuration))->createRequest($node)->getOptions()['json'];
    }
}
