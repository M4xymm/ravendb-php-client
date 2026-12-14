<?php

namespace RavenDB\ServerWide\Commands;

use RavenDB\Exceptions\IllegalStateException;
use RavenDB\Http\HttpResponse;
use JsonException;
use Throwable;

final class TopologyCommandHelper
{
    private const MAX_RESPONSE_LENGTH_IN_MESSAGE = 4096;

    public static function assertTopologyResponse(string $url, ?HttpResponse $response, string $requiredField): void
    {
        try {
            $json = json_decode($response?->getContent() ?? '', true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            self::throwParseFailure($url, $response, $e);
        }

        if (!is_array($json) || !array_key_exists($requiredField, $json)) {
            self::throwUnexpectedTopologyResponse($url, $response);
        }
    }

    public static function throwParseFailure(string $url, ?HttpResponse $response, Throwable $error): never
    {
        throw new IllegalStateException(
            "Failed to parse the topology response from '" . $url . "'. "
            . "This may indicate that the URL does not point to a RavenDB server. Response: " . self::describe($response),
            $error
        );
    }

    private static function throwUnexpectedTopologyResponse(string $url, ?HttpResponse $response): never
    {
        throw new IllegalStateException(
            "Received an unexpected topology response from '" . $url . "'. "
            . "This may indicate that the URL does not point to a RavenDB server. Response: " . self::describe($response)
        );
    }

    private static function describe(?HttpResponse $response): string
    {
        $content = $response?->getContent() ?? '';
        if (strlen($content) <= self::MAX_RESPONSE_LENGTH_IN_MESSAGE) {
            return $content;
        }

        return substr($content, 0, self::MAX_RESPONSE_LENGTH_IN_MESSAGE) . '... (truncated)';
    }
}
