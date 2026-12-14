<?php

namespace RavenDB\Documents\Operations;

use RavenDB\Documents\Operations\Backups\BackupResult;
use RavenDB\Documents\Operations\Backups\ShardedBackupProgress;
use RavenDB\Documents\Operations\Backups\ShardedBackupResult;
use RavenDB\Documents\Smuggler\ShardedSmugglerProgress;
use RavenDB\Documents\Smuggler\ShardedSmugglerResult;
use RavenDB\Documents\Smuggler\SmugglerResult;
use RavenDB\Extensions\JsonExtensions;
use RavenDB\ServerWide\Operations\RestoreProgress;
use RavenDB\ServerWide\Operations\RestoreResult;

class OperationState
{
    private const PROGRESS_TYPES = [
        'Raven.Client.Documents.Operations.DeterminateProgress, Raven.Client' => DeterminateProgress::class,
        'Raven.Client.Documents.Operations.IndeterminateProgress, Raven.Client' => IndeterminateProgress::class,
        'Raven.Client.Documents.Operations.IndeterminateProgressCount, Raven.Client' => IndeterminateProgressCount::class,
        'Raven.Client.ServerWide.Operations.RestoreProgress, Raven.Client' => RestoreProgress::class,
        'Raven.Client.Documents.Operations.BulkInsertProgress, Raven.Client' => BulkInsertProgress::class,
        'Raven.Client.Documents.Smuggler.ShardedSmugglerProgress, Raven.Client' => ShardedSmugglerProgress::class,
        'Raven.Client.Documents.Operations.Backups.ShardedBackupProgress, Raven.Client' => ShardedBackupProgress::class,
    ];

    private const RESULT_TYPES = [
        'Raven.Client.Documents.Operations.BulkOperationResult, Raven.Client' => BulkOperationResult::class,
        'Raven.Client.Documents.Operations.OperationExceptionResult, Raven.Client' => OperationExceptionResult::class,
        'Raven.Client.Documents.Smuggler.SmugglerResult, Raven.Client' => SmugglerResult::class,
        'Raven.Client.Documents.Operations.Backups.BackupResult, Raven.Client' => BackupResult::class,
        'Raven.Client.ServerWide.Operations.RestoreResult, Raven.Client' => RestoreResult::class,
        'Raven.Client.Documents.Smuggler.ShardedSmugglerResult, Raven.Client' => ShardedSmugglerResult::class,
        'Raven.Client.Documents.Operations.Backups.ShardedBackupResult, Raven.Client' => ShardedBackupResult::class,
    ];

    private ?OperationResultInterface $result = null;
    private ?array $rawResult = null;
    private ?OperationProgressInterface $progress = null;
    private ?OperationStatus $status = null;

    public static function fromArray(array $data): OperationState
    {
        $state = new OperationState();
        $state->status = OperationStatus::tryFrom($data['Status'] ?? '');
        $state->progress = self::createProgress($data['Progress'] ?? null);
        $state->rawResult = $data['Result'] ?? null;
        $state->result = self::createResult($state->rawResult, $state->status);

        return $state;
    }

    private static function createProgress(?array $data): ?OperationProgressInterface
    {
        $progressClass = self::PROGRESS_TYPES[$data['$type'] ?? ''] ?? null;
        if ($progressClass === null) {
            return null;
        }

        return JsonExtensions::getDefaultMapper()->denormalize($data, $progressClass);
    }

    public static function createResult(?array $data, ?OperationStatus $status = null): ?OperationResultInterface
    {
        if ($data === null) {
            return null;
        }

        $resultClass = self::RESULT_TYPES[$data['$type'] ?? ''] ?? null;
        if ($resultClass === null && $status === OperationStatus::Faulted) {
            $resultClass = OperationExceptionResult::class;
        }

        if ($resultClass === null) {
            return null;
        }

        if (is_subclass_of($resultClass, ShardedOperationResultInterface::class)) {
            return self::createShardedResult($data, new $resultClass());
        }

        return JsonExtensions::getDefaultMapper()->denormalize($data, $resultClass);
    }

    private static function createShardedResult(array $data, ShardedOperationResultInterface $result): ShardedOperationResultInterface
    {
        foreach ($data['Results'] ?? [] as $nodeResult) {
            $result->combineWith(self::createResult($nodeResult['Result'] ?? null), $nodeResult['ShardNumber'] ?? 0, $nodeResult['NodeTag'] ?? null);
        }

        return $result;
    }

    public function getResult(): ?OperationResultInterface
    {
        return $this->result;
    }

    public function setResult(?OperationResultInterface $result): void
    {
        $this->result = $result;
    }

    public function getRawResult(): ?array
    {
        return $this->rawResult;
    }

    public function getProgress(): ?OperationProgressInterface
    {
        return $this->progress;
    }

    public function setProgress(?OperationProgressInterface $progress): void
    {
        $this->progress = $progress;
    }

    public function getStatus(): ?OperationStatus
    {
        return $this->status;
    }

    public function setStatus(?OperationStatus $status): void
    {
        $this->status = $status;
    }

    public function toJson(): array
    {
        return [
            'Progress' => $this->progress?->toJson(),
            'Result' => $this->result?->toJson() ?? $this->rawResult,
            'Status' => $this->status?->value,
        ];
    }
}
