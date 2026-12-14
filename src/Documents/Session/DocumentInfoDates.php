<?php

namespace RavenDB\Documents\Session;

use DateTimeInterface;

class DocumentInfoDates
{
    private array $map = [];

    public function clear(): void
    {
        $this->map = [];
    }

    public function put(DateTimeInterface $key, DocumentInfo $value): void
    {
        $this->map[self::keyOf($key)] = $value;
    }

    public function get(DateTimeInterface $key): ?DocumentInfo
    {
        return $this->map[self::keyOf($key)] ?? null;
    }

    public function containsKey(DateTimeInterface $key): bool
    {
        return array_key_exists(self::keyOf($key), $this->map);
    }

    // dates travel with millisecond precision, so keys compare the same instant at that precision
    private static function keyOf(DateTimeInterface $date): string
    {
        return $date->format('U.v');
    }
}
