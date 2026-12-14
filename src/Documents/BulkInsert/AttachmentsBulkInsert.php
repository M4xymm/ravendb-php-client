<?php

namespace RavenDB\Documents\BulkInsert;

use RavenDB\Documents\Commands\Batches\PutAttachmentCommandHelper;
use RavenDB\Documents\Operations\Attachments\StoreAttachmentParametersInterface;

class AttachmentsBulkInsert
{
    private BulkInsertOperation $operation;
    private string $id;

    public function __construct(BulkInsertOperation $operation, string $id)
    {
        $this->operation = $operation;
        $this->id = $id;
    }

    /**
     * @param string|resource|null $stream ignored when parameters are given
     */
    public function store(StoreAttachmentParametersInterface|string $nameOrParameters, mixed $stream = null, ?string $contentType = null): void
    {
        $name = $nameOrParameters;
        $remoteParameters = null;
        if ($nameOrParameters instanceof StoreAttachmentParametersInterface) {
            $name = $nameOrParameters->getName();
            $stream = $nameOrParameters->getStream();
            $contentType = $nameOrParameters->getContentType();
            $remoteParameters = $nameOrParameters->getRemoteParameters();
        }

        PutAttachmentCommandHelper::validateStream($stream);
        $bytes = is_resource($stream) ? stream_get_contents($stream) : $stream;
        $this->operation->storeAttachment($this->id, $name, $bytes, $contentType, $remoteParameters);
    }
}
