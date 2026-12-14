<?php

namespace RavenDB\Documents\Operations\Backups;

use RavenDB\Documents\Operations\ShardNodeOperationResult;

class ShardNodeBackupResult extends ShardNodeOperationResult
{
    public function isShouldPersist(): bool
    {
        return true;
    }
}
