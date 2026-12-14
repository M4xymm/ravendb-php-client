<?php

namespace RavenDB\Documents\Smuggler;

use RavenDB\Documents\Operations\OperationResultInterface;
use RavenDB\Documents\Operations\ShardedOperationResultInterface;
use RavenDB\Exceptions\UnsupportedOperationException;

class ShardedSmugglerResult implements ShardedOperationResultInterface
{
    /** @var array<ShardNodeSmugglerResult> */
    private array $results = [];

    /**
     * @return array<ShardNodeSmugglerResult>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    /**
     * @param array<ShardNodeSmugglerResult> $results
     */
    public function setResults(array $results): void
    {
        $this->results = $results;
    }

    public function combineWith(?OperationResultInterface $result, int $shardNumber, ?string $nodeTag): void
    {
        if (!$result instanceof SmugglerResult) {
            return;
        }

        $nodeResult = new ShardNodeSmugglerResult();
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
            'Results' => array_map(fn(ShardNodeSmugglerResult $result) => $result->toJson(), $this->results),
        ];
    }

    public function isShouldPersist(): bool
    {
        return true;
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
