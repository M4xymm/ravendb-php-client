<?php

namespace RavenDB\Documents\Smuggler;

use RavenDB\Documents\Operations\ShardNodeOperationResult;

class ShardNodeSmugglerResult extends ShardNodeOperationResult
{
    public function isShouldPersist(): bool
    {
        return true;
    }
}
