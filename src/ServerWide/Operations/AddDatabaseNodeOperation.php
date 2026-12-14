<?php

namespace RavenDB\ServerWide\Operations;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Http\RavenCommand;
use RavenDB\Utils\ClientShardHelper;

class AddDatabaseNodeOperation implements ServerOperationInterface
{
    private ?string $databaseName = null;
    private ?string $node = null;

    public function __construct(?string $databaseName, ?string $node = null, ?int $shardNumber = null)
    {
        $this->databaseName = $shardNumber === null ? $databaseName : ClientShardHelper::toShardName($databaseName, $shardNumber);
        $this->node = $node;
    }

    public function getCommand(DocumentConventions $conventions): RavenCommand
    {
        return new AddDatabaseNodeCommand($this->databaseName, $this->node);
    }

}
