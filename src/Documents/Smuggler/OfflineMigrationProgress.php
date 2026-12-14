<?php

namespace RavenDB\Documents\Smuggler;

use Symfony\Component\Serializer\Attribute\SerializedName;

class OfflineMigrationProgress extends SmugglerProgress
{
    #[SerializedName('DataExporter')]
    private ?Counts $dataExporter = null;

    public function getDataExporter(): ?Counts
    {
        return $this->dataExporter;
    }

    public function setDataExporter(?Counts $dataExporter): void
    {
        $this->dataExporter = $dataExporter;
    }
}
