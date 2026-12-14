<?php

namespace RavenDB\ServerWide\Operations\Migration;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Http\RavenCommand;
use RavenDB\ServerWide\Operations\ServerOperationInterface;

class OfflineMigrationOperation implements ServerOperationInterface
{
    private OfflineMigrationConfiguration $configuration;

    public function __construct(?OfflineMigrationConfiguration $configuration)
    {
        if ($configuration === null) {
            throw new IllegalArgumentException('Configuration cannot be null');
        }

        $configuration->validate();
        $this->configuration = $configuration;
    }

    public function getCommand(DocumentConventions $conventions): RavenCommand
    {
        return new OfflineMigrationCommand($conventions, $this->configuration);
    }
}
