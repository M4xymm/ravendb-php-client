<?php

namespace RavenDB\ServerWide\Operations\Migration;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\Operations\OperationIdResult;
use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Http\HttpRequest;
use RavenDB\Http\HttpRequestInterface;
use RavenDB\Http\RavenCommand;
use RavenDB\Http\ServerNode;

class OfflineMigrationCommand extends RavenCommand
{
    private OfflineMigrationConfiguration $configuration;

    public function __construct(?DocumentConventions $conventions, ?OfflineMigrationConfiguration $configuration)
    {
        parent::__construct(OperationIdResult::class);

        if ($conventions === null) {
            throw new IllegalArgumentException('Conventions cannot be null');
        }

        if ($configuration === null) {
            throw new IllegalArgumentException('Configuration cannot be null');
        }

        $this->configuration = $configuration;
    }

    public function isReadRequest(): bool
    {
        return false;
    }

    public function createUrl(ServerNode $serverNode): string
    {
        return $serverNode->getUrl() . '/admin/migrate/offline';
    }

    public function createRequest(ServerNode $serverNode): HttpRequestInterface
    {
        $options = [
            'json' => $this->getMapper()->normalize($this->configuration, 'json'),
            'headers' => [
                'Content-Type' => 'application/json'
            ]
        ];

        return new HttpRequest($this->createUrl($serverNode), HttpRequest::POST, $options);
    }

    public function setResponse(?string $response, bool $fromCache): void
    {
        if ($response == null) {
            $this->throwInvalidResponse();
        }

        $this->result = $this->getMapper()->deserialize($response, OperationIdResult::class, 'json');
    }
}
