<?php

namespace RavenDB\Documents\Operations\Backups;

use RavenDB\Documents\Operations\OperationResultInterface;
use RavenDB\Documents\Operations\ShardedOperationResultInterface;
use RavenDB\Exceptions\UnsupportedOperationException;

class ShardedBackupResult implements ShardedOperationResultInterface
{
    /** @var array<ShardNodeBackupResult> */
    private array $results = [];

    /**
     * @return array<ShardNodeBackupResult>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    /**
     * @param array<ShardNodeBackupResult> $results
     */
    public function setResults(array $results): void
    {
        $this->results = $results;
    }

    public function combineWith(?OperationResultInterface $result, int $shardNumber, ?string $nodeTag): void
    {
        if (!$result instanceof BackupResult) {
            return;
        }

        $nodeResult = new ShardNodeBackupResult();
        $nodeResult->setResult($result);
        $nodeResult->setShardNumber($shardNumber);
        $nodeResult->setNodeTag($nodeTag);
        $this->results[] = $nodeResult;
    }

    public function getMessage(): ?string
    {
        return null;
    }

    public function toJson(): array
    {
        return [
            'Results' => array_map(fn(ShardNodeBackupResult $result) => $result->toJson(), $this->results),
        ];
    }

    public function isShouldPersist(): bool
    {
        return false;
    }

    public function canMerge(): bool
    {
        return false;
    }

    public function mergeWith(OperationResultInterface $result): void
    {
        throw new UnsupportedOperationException();
    }
}
