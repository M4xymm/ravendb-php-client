<?php

namespace RavenDB\Documents\Operations\Backups\Sharding;

use Symfony\Component\Serializer\Attribute\SerializedName;

class SingleShardRestoreSetting
{
    #[SerializedName("ShardNumber")]
    private int $shardNumber = 0;

    #[SerializedName("NodeTag")]
    private ?string $nodeTag = null;

    #[SerializedName("FolderName")]
    private ?string $folderName = null;

    #[SerializedName("LastFileNameToRestore")]
    private ?string $lastFileNameToRestore = null;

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

    public function getFolderName(): ?string
    {
        return $this->folderName;
    }

    public function setFolderName(?string $folderName): void
    {
        $this->folderName = $folderName;
    }

    public function getLastFileNameToRestore(): ?string
    {
        return $this->lastFileNameToRestore;
    }

    public function setLastFileNameToRestore(?string $lastFileNameToRestore): void
    {
        $this->lastFileNameToRestore = $lastFileNameToRestore;
    }
}
