<?php

namespace RavenDB\Documents\Smuggler;

use Symfony\Component\Serializer\Attribute\SerializedName;

class OfflineMigrationResult extends SmugglerResult
{
    #[SerializedName('DataExporter')]
    private ?Counts $dataExporter = null;

    public function __construct()
    {
        $this->dataExporter = new Counts();
    }

    public function getDataExporter(): ?Counts
    {
        return $this->dataExporter;
    }

    public function setDataExporter(?Counts $dataExporter): void
    {
        $this->dataExporter = $dataExporter;
    }

    public function getProgress(): OfflineMigrationProgress
    {
        /** @var OfflineMigrationProgress $progress */
        $progress = parent::getProgress();
        $progress->setDataExporter($this->dataExporter);
        return $progress;
    }

    protected function createProgress(): OfflineMigrationProgress
    {
        return new OfflineMigrationProgress();
    }
}
