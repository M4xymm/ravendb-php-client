<?php

namespace RavenDB\Documents\Operations\Backups\Sharding;

use Symfony\Component\Serializer\Attribute\SerializedName;

class ShardedRestoreSettings
{
    #[SerializedName("Shards")]
    private ?SingleShardRestoreSettingMap $shards = null;

    public function getShards(): ?SingleShardRestoreSettingMap
    {
        return $this->shards;
    }

    /**
     * @param SingleShardRestoreSettingMap|array<int, SingleShardRestoreSetting>|null $shards settings by shard number
     */
    public function setShards(null|SingleShardRestoreSettingMap|array $shards): void
    {
        $this->shards = is_array($shards) ? SingleShardRestoreSettingMap::fromArray($shards) : $shards;
    }

    public function __clone()
    {
        if ($this->shards === null) {
            return;
        }

        $shards = new SingleShardRestoreSettingMap();
        foreach ($this->shards as $shardNumber => $setting) {
            $shards[$shardNumber] = clone $setting;
        }
        $this->shards = $shards;
    }
}
