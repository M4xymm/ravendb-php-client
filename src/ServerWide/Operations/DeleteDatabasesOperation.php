<?php

namespace RavenDB\ServerWide\Operations;

use RavenDB\Type\Duration;
use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Http\RavenCommand;
use RavenDB\Type\StringArray;
use RavenDB\Utils\ClientShardHelper;

// !status = DONE
class DeleteDatabasesOperation implements ServerOperationInterface
{
    private DeleteDatabaseCommandParameters $parameters;

    /**
     * @param DeleteDatabaseCommandParameters|string|null                   $databaseNameOrParameters
     * @param bool               $hardDelete
     * @param string             $fromNode
     * @param Duration|null $timeToWaitForConfirmation
     * @param int|null $shardNumber
     */
    public function __construct($databaseNameOrParameters, bool $hardDelete = false, string $fromNode = '', ?Duration $timeToWaitForConfirmation = null, ?int $shardNumber = null)
    {
        if (!$databaseNameOrParameters instanceof DeleteDatabaseCommandParameters) {
            if ($shardNumber !== null) {
                if (empty($fromNode)) {
                    throw new IllegalArgumentException("Must specify node when deleting a shard.");
                }
                $databaseNameOrParameters = ClientShardHelper::toShardName($databaseNameOrParameters, $shardNumber);
            }
            $this->initWithDatabaseName($databaseNameOrParameters, $hardDelete, $fromNode, $timeToWaitForConfirmation);
            return;
        }

        $this->initWithParameters($databaseNameOrParameters);
    }

    public function initWithDatabaseName($databaseName, bool $hardDelete = false, string $fromNode = '', ?Duration $timeToWaitForConfirmation = null): void
    {
        $parameters = new DeleteDatabaseCommandParameters();

        $databases = new StringArray();
        $databases->append($databaseName);
        $parameters->setDatabaseNames($databases);

        $parameters->setHardDelete($hardDelete);
        $parameters->setTimeToWaitForConfirmation($timeToWaitForConfirmation);

        if (!empty($fromNode)) {
            $nodes = new StringArray();
            $nodes->append($fromNode);
            $parameters->setFromNodes($nodes);
        }

        $this->parameters = $parameters;
    }

    public function initWithParameters(?DeleteDatabaseCommandParameters $parameters): void
    {
        if ($parameters == null) {
            throw new IllegalArgumentException("Parameters cannot be null");
        }

        if ($parameters->getDatabaseNames() == null || count($parameters->getDatabaseNames()) == 0) {
            throw new IllegalArgumentException("Database names cannot be null");
        }

        foreach ($parameters->getDatabaseNames() as $databaseName) {
            if (str_contains($databaseName, '$') && count($parameters->getFromNodes()) == 0) {
                throw new IllegalArgumentException("Must specify node when deleting a shard.");
            }
        }

        $this->parameters = $parameters;
    }

    public function getCommand(DocumentConventions $conventions): RavenCommand
    {
        return new DeleteDatabaseCommand($conventions, $this->parameters);
    }
}
