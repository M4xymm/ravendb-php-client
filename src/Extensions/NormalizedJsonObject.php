<?php

namespace RavenDB\Extensions;

/**
 * Already normalized map whose int keys must still be encoded as a JSON object.
 */
final class NormalizedJsonObject extends \ArrayObject
{
    public const EMPTY_MAPS_AS_OBJECTS = 'raven_empty_maps_as_objects';

    public static function forEmptyMap(array $context): ?self
    {
        return ($context[self::EMPTY_MAPS_AS_OBJECTS] ?? false) ? new self() : null;
    }
}
