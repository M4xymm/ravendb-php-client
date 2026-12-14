<?php

namespace tests\RavenDB\Test\Issues\_RavenDB_14386Test;

use RavenDB\Documents\Commands\Batches\CommandDataInterface;
use RavenDB\Documents\Commands\Batches\CommandType;
use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\Session\InMemoryDocumentSessionOperations;

class CopyTimeSeriesCommandData implements CommandDataInterface
{
    public function __construct(
        private readonly string $id,
        private readonly string $name,
        private readonly string $destinationId,
        private readonly string $destinationName
    ) {
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getChangeVector(): ?string
    {
        return null;
    }

    public function getType(): ?CommandType
    {
        return CommandType::timeSeriesCopy();
    }

    public function serialize(?DocumentConventions $conventions): array
    {
        return [
            "Id" => $this->id,
            "Name" => $this->name,
            "DestinationId" => $this->destinationId,
            "DestinationName" => $this->destinationName,
            "Type" => CommandType::TIME_SERIES_COPY,
            "From" => null,
            "To" => null,
        ];
    }

    public function onBeforeSaveChanges(?InMemoryDocumentSessionOperations $session): void
    {
    }
}
