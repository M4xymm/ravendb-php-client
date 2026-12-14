<?php

namespace RavenDB\Documents\BulkInsert;

enum CompressionLevel
{
    case Optimal;
    case Fastest;
    case NoCompression;
    case SmallestSize;

    public function gzipLevel(): ?int
    {
        return match ($this) {
            self::Optimal => 6,
            self::Fastest => 1,
            self::NoCompression => null,
            self::SmallestSize => 9,
        };
    }
}
