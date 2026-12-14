<?php

namespace RavenDB\Documents\Operations;

use RavenDB\Exceptions\UnsupportedOperationException;

class BulkInsertProgress implements OperationProgressInterface
{
    private int $total = 0;
    private int $batchCount = 0;
    private ?string $lastProcessedId = null;
    private int $documentsProcessed = 0;
    private int $attachmentsProcessed = 0;
    private int $countersProcessed = 0;
    private int $timeSeriesProcessed = 0;

    public function getTotal(): int
    {
        return $this->total;
    }

    public function setTotal(int $total): void
    {
        $this->total = $total;
    }

    public function getBatchCount(): int
    {
        return $this->batchCount;
    }

    public function setBatchCount(int $batchCount): void
    {
        $this->batchCount = $batchCount;
    }

    public function getLastProcessedId(): ?string
    {
        return $this->lastProcessedId;
    }

    public function setLastProcessedId(?string $lastProcessedId): void
    {
        $this->lastProcessedId = $lastProcessedId;
    }

    public function getDocumentsProcessed(): int
    {
        return $this->documentsProcessed;
    }

    public function setDocumentsProcessed(int $documentsProcessed): void
    {
        $this->documentsProcessed = $documentsProcessed;
    }

    public function getAttachmentsProcessed(): int
    {
        return $this->attachmentsProcessed;
    }

    public function setAttachmentsProcessed(int $attachmentsProcessed): void
    {
        $this->attachmentsProcessed = $attachmentsProcessed;
    }

    public function getCountersProcessed(): int
    {
        return $this->countersProcessed;
    }

    public function setCountersProcessed(int $countersProcessed): void
    {
        $this->countersProcessed = $countersProcessed;
    }

    public function getTimeSeriesProcessed(): int
    {
        return $this->timeSeriesProcessed;
    }

    public function setTimeSeriesProcessed(int $timeSeriesProcessed): void
    {
        $this->timeSeriesProcessed = $timeSeriesProcessed;
    }

    public function __toString(): string
    {
        $message = sprintf("Inserted %s items in %s batches.", number_format($this->total), number_format($this->batchCount));

        if ($this->lastProcessedId !== null) {
            $message .= " Last document ID: '" . $this->lastProcessedId . "'";
        }

        return $message;
    }

    public function toJson(): array
    {
        return [
            'Total' => $this->total,
            'BatchCount' => $this->batchCount,
            'LastProcessedId' => $this->lastProcessedId,
            'DocumentsProcessed' => $this->documentsProcessed,
            'AttachmentsProcessed' => $this->attachmentsProcessed,
            'CountersProcessed' => $this->countersProcessed,
            'TimeSeriesProcessed' => $this->timeSeriesProcessed,
        ];
    }

    public function clone(): OperationProgressInterface
    {
        throw new UnsupportedOperationException('BulkInsertProgress cannot be cloned.');
    }

    public function canMerge(): bool
    {
        return false;
    }

    public function mergeWith(OperationProgressInterface $progress): void
    {
        throw new UnsupportedOperationException('BulkInsertProgress cannot be merged.');
    }
}
