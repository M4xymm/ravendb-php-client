<?php

namespace RavenDB\Documents\BulkInsert;

use RavenDB\Http\HttpRequest;
use RavenDB\Http\HttpRequestInterface;
use RavenDB\Http\ServerNode;
use RavenDB\Http\VoidRavenCommand;

class BulkInsertCommand extends VoidRavenCommand
{
    private int $id;
    private string $body;
    private CompressionLevel $compressionLevel;
    private bool $skipOverwriteIfUnchanged;

    public function __construct(
        int $id,
        string $body,
        ?string $nodeTag,
        CompressionLevel|bool $compressionLevel = CompressionLevel::NoCompression,
        bool $skipOverwriteIfUnchanged = false
    ) {
        parent::__construct();

        $this->id = $id;
        $this->body = $body;
        $this->selectedNodeTag = $nodeTag;
        $this->compressionLevel = match ($compressionLevel) {
            true => CompressionLevel::Fastest,
            false => CompressionLevel::NoCompression,
            default => $compressionLevel,
        };
        $this->skipOverwriteIfUnchanged = $skipOverwriteIfUnchanged;
    }

    public function createUrl(ServerNode $serverNode): string
    {
        return $serverNode->getUrl() . "/databases/" . $serverNode->getDatabase()
            . "/bulk_insert?id=" . $this->id
            . "&skipOverwriteIfUnchanged=" . ($this->skipOverwriteIfUnchanged ? "true" : "false");
    }

    public function createRequest(ServerNode $serverNode): HttpRequestInterface
    {
        $headers = ['Content-Type' => 'application/json; charset=utf-8'];
        $body = $this->body;

        $gzipLevel = $this->compressionLevel->gzipLevel();
        if ($gzipLevel !== null) {
            $headers['Content-Encoding'] = 'gzip';
            $body = gzencode($body, $gzipLevel);
        }

        return new HttpRequest($this->createUrl($serverNode), HttpRequest::POST, [
            'headers' => $headers,
            'body' => $body,
        ]);
    }
}
