<?php

namespace RavenDB\ServerWide\Commands;

use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Http\HttpRequest;
use RavenDB\Http\HttpRequestInterface;
use RavenDB\Http\HttpResponseInterface;
use RavenDB\Http\RavenCommand;
use RavenDB\Http\RavenCommandResponseType;
use RavenDB\Http\ServerNode;

class GetRawStreamResultCommand extends RavenCommand
{
    private string $commandUrl;
    /** @var resource|null */
    private $headerStream;
    private string $method;

    /**
     * @param resource|null $headerStream
     */
    public function __construct(?string $commandUrl, $headerStream = null, string $method = HttpRequest::GET)
    {
        parent::__construct();

        if ($commandUrl === null || trim($commandUrl) === '') {
            throw new IllegalArgumentException('command path should not be empty');
        }

        $this->commandUrl = $commandUrl;
        $this->headerStream = $headerStream;
        $this->method = $method;
        $this->responseType = RavenCommandResponseType::raw();
    }

    public function isReadRequest(): bool
    {
        return true;
    }

    public function createUrl(ServerNode $serverNode): string
    {
        return $serverNode->getUrl() . (str_starts_with($this->commandUrl, '/') ? '' : '/') . $this->commandUrl;
    }

    public function createRequest(ServerNode $serverNode): HttpRequestInterface
    {
        $request = new HttpRequest($this->createUrl($serverNode), $this->method);

        if ($this->headerStream !== null) {
            if (stream_get_meta_data($this->headerStream)['seekable']) {
                rewind($this->headerStream);
            }
            $request->setOptions(['body' => $this->headerStream]);
        }

        return $request;
    }

    public function setResponseRaw(HttpResponseInterface $response): void
    {
        $this->result = fopen('php://temp', 'r+');
        fwrite($this->result, $response->getContent());
        rewind($this->result);
    }

    /**
     * @return resource|null
     */
    public function getResult()
    {
        return $this->result;
    }
}
