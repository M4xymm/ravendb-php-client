<?php

namespace RavenDB\Http\Adapter;

use Exception;
use InvalidArgumentException;
use RavenDB\Extensions\JsonExtensions;
use RavenDB\Http\HttpClientInterface;
use RavenDB\Http\HttpCompressionAlgorithm;
use RavenDB\Http\HttpRequestInterface;
use RavenDB\Http\HttpResponseInterface;
use RavenDB\Http\StreamedHttpResponse;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface as SymfonyHttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Component\HttpClient\HttpClient as SymfonyHttpClient;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

class HttpClient implements HttpClientInterface
{
    private const JSON_ENCODE_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    private static ?SymfonyHttpClientInterface $client = null;

    private static string $proxy;

    private array $clientOptions;

    public function __construct(
        array $options = [],
        private ?HttpCompressionAlgorithm $requestCompression = null,
        private bool $useDecompression = true
    ) {
        $this->clientOptions = $options;
    }

    protected function getClient(): SymfonyHttpClientInterface
    {
        if (self::$client == null) {
            self::$client = SymfonyHttpClient::create();
        }
        return self::$client;
    }

    /**
     * @throws Exception
     * @throws TransportExceptionInterface
     */
    public function execute(HttpRequestInterface $request): HttpResponseInterface
    {
        return HttpResponseTransformer::fromHttpClientResponse($this->send($request));
    }

    public function stream(HttpRequestInterface $request): StreamedHttpResponse
    {
        return new StreamedHttpResponse($this->send($request));
    }

    private function send(HttpRequestInterface $request): ResponseInterface
    {
        $options = array_merge($this->clientOptions, $request->getOptions());

        if (!empty(self::$proxy) && !key_exists('proxy', $options)) {
            $options['proxy'] = self::$proxy;
        }

        $this->updateRequestBody($options);
        $this->applyCompression($options);

        return $this->getClient()->request($request->getMethod(), $request->getUrl(), $options);
    }

    // Symfony client use json_encode to serialize request data,
    // we need to have more control over serialization,
    // so we are going to serialize it throughout our serializer.
    private function updateRequestBody(array &$options): void
    {
        if (array_key_exists('json', $options)) {
            if (array_key_exists('body', $options)) {
                throw new InvalidArgumentException('Define either the "json" or the "body" option, setting both is not supported.');
            }

            $json = array_key_exists('json_map_paths', $options)
                ? self::serializeWithEmptyLists($options['json'], $options['json_map_paths'])
                : JsonExtensions::getDefaultEntityMapper()->serialize($options['json'], 'json', [
                    "empty_array_as_object" => true,
                    "json_encode_options" => self::JSON_ENCODE_OPTIONS
                ]);

            unset($options['json'], $options['json_map_paths']);

            $options['body'] = $json;
            $options['headers']['Content-type'] = 'application/json; charset=utf8';
        }
    }

    // Without "json_map_paths" every empty array goes out as {}, which the server rejects where it expects a list.
    // With it, empty arrays go out as [] except at the given map paths (dot-separated, "*" matches any key).
    private static function serializeWithEmptyLists(mixed $json, array $mapPaths): string
    {
        $normalized = JsonExtensions::getDefaultEntityMapper()->normalize($json, 'json', [
            AbstractObjectNormalizer::PRESERVE_EMPTY_OBJECTS => true
        ]);

        foreach ($mapPaths as $path) {
            self::encodeEmptyMapsAsObjects($normalized, explode('.', $path));
        }

        return json_encode($normalized, self::JSON_ENCODE_OPTIONS | JSON_THROW_ON_ERROR);
    }

    private static function encodeEmptyMapsAsObjects(mixed &$node, array $keys): void
    {
        if (empty($keys)) {
            if ($node === []) {
                $node = new \stdClass();
            }
            return;
        }

        if (!is_array($node)) {
            return;
        }

        $key = array_shift($keys);
        foreach ($node as $childKey => &$child) {
            if ($key === '*' || (string)$childKey === $key) {
                self::encodeEmptyMapsAsObjects($child, $keys);
            }
        }
    }

    private function applyCompression(array &$options): void
    {
        if (!$this->useDecompression) {
            $options['headers']['Accept-Encoding'] = 'identity';
        }

        $body = $options['body'] ?? null;
        if ($this->requestCompression === null || !is_string($body) || $body === '' || isset($options['headers']['Content-Encoding'])) {
            return;
        }

        $options['body'] = $this->requestCompression->compress($body);
        $options['headers']['Content-Encoding'] = $this->requestCompression->getContentEncoding();
    }

    public static function useProxy(string $proxy): void
    {
        self::$proxy = $proxy;
    }
}
