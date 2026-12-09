<?php

namespace RavenDB\Documents\Indexes;

use RavenDB\Type\ValueObjectInterface;

class RangeType implements ValueObjectInterface
{
    private const NONE = 'None';
    private const LONG = 'Long';
    private const DOUBLE = 'Double';

    private string $value;

    public function __construct(string $value)
    {
        $this->setValue($value);
    }

    public function __toString(): string
    {
        return $this->getValue();
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): void
    {
        $this->value = $value;
    }

    public function isNone(): bool
    {
        return $this->value == self::NONE;
    }

    public static function none(): RangeType
    {
        return new RangeType(self::NONE);
    }

    public function isLong(): bool
    {
        return $this->value == self::LONG;
    }

    public static function long(): RangeType
    {
        return new RangeType(self::LONG);
    }

    public function isDouble(): bool
    {
        return $this->value == self::DOUBLE;
    }

    public static function double(): RangeType
    {
        return new RangeType(self::DOUBLE);
    }
}
