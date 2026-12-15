<?php

namespace RavenDB\Extensions;

/**
 * Already normalized map whose int keys must still be encoded as a JSON object.
 */
final class NormalizedJsonObject extends \ArrayObject
{
    public const MAPS_AS_OBJECTS = 'raven_maps_as_objects';

    public static function isEnabled(array $context): bool
    {
        return $context[self::MAPS_AS_OBJECTS] ?? false;
    }

    public static function forEmptyMap(array $context): ?self
    {
        return self::isEnabled($context) ? new self() : null;
    }
}
