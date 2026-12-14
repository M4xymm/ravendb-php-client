<?php

namespace RavenDB\ServerWide\Operations\Migration;

use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\Type\Duration;
use RavenDB\Utils\StringUtils;
use Symfony\Component\Serializer\Attribute\SerializedName;

class OfflineMigrationConfiguration
{
    #[SerializedName('DataDirectory')]
    private ?string $dataDirectory = null;
    #[SerializedName('OutputFilePath')]
    private ?string $outputFilePath = null;
    #[SerializedName('DataExporterFullPath')]
    private ?string $dataExporterFullPath = null;
    #[SerializedName('BatchSize')]
    private ?int $batchSize = null;
    #[SerializedName('IsRavenFs')]
    private bool $isRavenFs = false;
    #[SerializedName('IsCompressed')]
    private bool $isCompressed = false;
    #[SerializedName('JournalsPath')]
    private ?string $journalsPath = null;
    #[SerializedName('LogFileSize')]
    private ?int $logFileSize = null;
    #[SerializedName('MaxVerPages')]
    private ?int $maxVerPages = null;
    #[SerializedName('EncryptionKey')]
    private ?string $encryptionKey = null;
    #[SerializedName('EncryptionAlgorithm')]
    private ?string $encryptionAlgorithm = null;
    #[SerializedName('EncryptionKeyBitsSize')]
    private ?int $encryptionKeyBitsSize = null;
    #[SerializedName('Timeout')]
    private ?Duration $timeout = null;
    #[SerializedName('DatabaseRecord')]
    private ?DatabaseRecord $databaseRecord = null;

    public function __construct(?string $dataDirectory = null, ?string $dataExporterFullPath = null, ?DatabaseRecord $databaseRecord = null)
    {
        $this->dataDirectory = $dataDirectory;
        $this->dataExporterFullPath = $dataExporterFullPath;
        $this->databaseRecord = $databaseRecord;
    }

    public function validate(): void
    {
        if (StringUtils::isBlank($this->dataDirectory)) {
            throw new IllegalArgumentException('DataDirectory cannot be null or blank');
        }

        if (StringUtils::isBlank($this->dataExporterFullPath)) {
            throw new IllegalArgumentException('DataExporterFullPath cannot be null or blank');
        }

        if ($this->databaseRecord === null) {
            throw new IllegalArgumentException('DatabaseRecord cannot be null');
        }

        if (StringUtils::isBlank($this->databaseRecord->getDatabaseName())) {
            throw new IllegalArgumentException('DatabaseName cannot be null or blank');
        }
    }

    public function getDataDirectory(): ?string
    {
        return $this->dataDirectory;
    }

    public function setDataDirectory(?string $dataDirectory): void
    {
        $this->dataDirectory = $dataDirectory;
    }

    public function getOutputFilePath(): ?string
    {
        return $this->outputFilePath;
    }

    public function setOutputFilePath(?string $outputFilePath): void
    {
        $this->outputFilePath = $outputFilePath;
    }

    public function getDataExporterFullPath(): ?string
    {
        return $this->dataExporterFullPath;
    }

    public function setDataExporterFullPath(?string $dataExporterFullPath): void
    {
        $this->dataExporterFullPath = $dataExporterFullPath;
    }

    public function getBatchSize(): ?int
    {
        return $this->batchSize;
    }

    public function setBatchSize(?int $batchSize): void
    {
        $this->batchSize = $batchSize;
    }

    public function isRavenFs(): bool
    {
        return $this->isRavenFs;
    }

    public function setIsRavenFs(bool $isRavenFs): void
    {
        $this->isRavenFs = $isRavenFs;
    }

    public function isCompressed(): bool
    {
        return $this->isCompressed;
    }

    public function setIsCompressed(bool $isCompressed): void
    {
        $this->isCompressed = $isCompressed;
    }

    public function getJournalsPath(): ?string
    {
        return $this->journalsPath;
    }

    public function setJournalsPath(?string $journalsPath): void
    {
        $this->journalsPath = $journalsPath;
    }

    public function getLogFileSize(): ?int
    {
        return $this->logFileSize;
    }

    public function setLogFileSize(?int $logFileSize): void
    {
        $this->logFileSize = $logFileSize;
    }

    public function getMaxVerPages(): ?int
    {
        return $this->maxVerPages;
    }

    public function setMaxVerPages(?int $maxVerPages): void
    {
        $this->maxVerPages = $maxVerPages;
    }

    public function getEncryptionKey(): ?string
    {
        return $this->encryptionKey;
    }

    public function setEncryptionKey(?string $encryptionKey): void
    {
        $this->encryptionKey = $encryptionKey;
    }

    public function getEncryptionAlgorithm(): ?string
    {
        return $this->encryptionAlgorithm;
    }

    public function setEncryptionAlgorithm(?string $encryptionAlgorithm): void
    {
        $this->encryptionAlgorithm = $encryptionAlgorithm;
    }

    public function getEncryptionKeyBitsSize(): ?int
    {
        return $this->encryptionKeyBitsSize;
    }

    public function setEncryptionKeyBitsSize(?int $encryptionKeyBitsSize): void
    {
        $this->encryptionKeyBitsSize = $encryptionKeyBitsSize;
    }

    public function getTimeout(): ?Duration
    {
        return $this->timeout;
    }

    public function setTimeout(?Duration $timeout): void
    {
        $this->timeout = $timeout;
    }

    public function getDatabaseRecord(): ?DatabaseRecord
    {
        return $this->databaseRecord;
    }

    public function setDatabaseRecord(?DatabaseRecord $databaseRecord): void
    {
        $this->databaseRecord = $databaseRecord;
    }
}
