<?php

namespace RavenDB\Documents\BulkInsert;

class BulkInsertOptions
{
    private CompressionLevel $compressionLevel = CompressionLevel::Fastest;
    private bool $skipOverwriteIfUnchanged = false;

    public function getCompressionLevel(): CompressionLevel
    {
        return $this->compressionLevel;
    }

    public function setCompressionLevel(CompressionLevel $compressionLevel): void
    {
        $this->compressionLevel = $compressionLevel;
    }

    /**
     * @deprecated Use getCompressionLevel()
     */
    public function isUseCompression(): bool
    {
        return $this->compressionLevel !== CompressionLevel::NoCompression;
    }

    /**
     * @deprecated Use setCompressionLevel()
     */
    public function setUseCompression(bool $useCompression): void
    {
        $this->compressionLevel = $useCompression ? CompressionLevel::Fastest : CompressionLevel::NoCompression;
    }

    /**
     * Determines whether we should skip overwriting a document when it is updated by exactly the same document (by comparing the content and the metadata)
     *
     * @return bool
     */
    public function isSkipOverwriteIfUnchanged(): bool
    {
        return $this->skipOverwriteIfUnchanged;
    }

    /**
     * Determines whether we should skip overwriting a document when it is updated by exactly the same document (by comparing the content and the metadata)
     *
     * @param bool $skipOverwriteIfUnchanged
     */
    public function setSkipOverwriteIfUnchanged(bool $skipOverwriteIfUnchanged): void
    {
        $this->skipOverwriteIfUnchanged = $skipOverwriteIfUnchanged;
    }
}
