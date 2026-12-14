<?php

namespace RavenDB\ServerWide\Operations;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Http\RavenCommand;
use RavenDB\Utils\ClientShardHelper;

class PromoteDatabaseNodeOperation implements ServerOperationInterface
{
    private ?string $databaseName;
    private ?string $node;

    public function __construct(?string $databaseName, ?string $node, ?int $shardNumber = null)
    {
        $this->databaseName = $shardNumber === null ? $databaseName : ClientShardHelper::toShardName($databaseName, $shardNumber);
        $this->node = $node;
    }

    public function getCommand(DocumentConventions $conventions): RavenCommand
    {
        return new PromoteDatabaseNodeCommand($this->databaseName, $this->node);
    }
}
