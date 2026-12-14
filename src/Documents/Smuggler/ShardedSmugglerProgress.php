<?php

namespace RavenDB\Documents\Smuggler;

use RavenDB\Documents\Operations\OperationProgressInterface;
use RavenDB\Documents\Operations\ShardedOperationProgressInterface;
use Symfony\Component\Serializer\Attribute\SerializedName;

class ShardedSmugglerProgress extends SmugglerProgress implements ShardedOperationProgressInterface
{
    #[SerializedName('ShardNumber')]
    private int $shardNumber = 0;

    #[SerializedName('NodeTag')]
    private ?string $nodeTag = null;

    public function getShardNumber(): int
    {
        return $this->shardNumber;
    }

    public function setShardNumber(int $shardNumber): void
    {
        $this->shardNumber = $shardNumber;
    }

    public function getNodeTag(): ?string
    {
        return $this->nodeTag;
    }

    public function setNodeTag(?string $nodeTag): void
    {
        $this->nodeTag = $nodeTag;
    }

    public function fill(?OperationProgressInterface $progress, int $shardNumber, ?string $nodeTag): void
    {
        $this->shardNumber = $shardNumber;
        $this->nodeTag = $nodeTag;

        if ($progress instanceof SmugglerProgress) {
            $this->copyCountsFrom($progress);
        }
    }
}
