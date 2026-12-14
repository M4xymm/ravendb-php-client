<?php

namespace RavenDB\Documents\Operations;

interface ShardedOperationProgressInterface extends OperationProgressInterface
{
    public function getShardNumber(): int;

    public function setShardNumber(int $shardNumber): void;

    public function getNodeTag(): ?string;

    public function setNodeTag(?string $nodeTag): void;

    public function fill(?OperationProgressInterface $progress, int $shardNumber, ?string $nodeTag): void;
}
