<?php

namespace RavenDB\Documents\Operations\Backups\Sharding;

use RavenDB\Type\TypedMap;

class SingleShardRestoreSettingMap extends TypedMap
{
    public function __construct()
    {
        parent::__construct(SingleShardRestoreSetting::class);
    }
}
