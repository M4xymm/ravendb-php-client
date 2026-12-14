<?php

namespace RavenDB\Documents\Operations;

interface ShardedOperationResultInterface extends OperationResultInterface
{
    /**
     * @return array<ShardNodeOperationResultInterface>
     */
    public function getResults(): array;

    public function combineWith(?OperationResultInterface $result, int $shardNumber, ?string $nodeTag): void;
}
