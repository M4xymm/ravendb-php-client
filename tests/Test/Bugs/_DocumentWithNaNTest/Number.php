<?php

namespace tests\RavenDB\Test\Bugs\_DocumentWithNaNTest;

class Number
{
    private ?string $id = null;
    private ?float $fNumber = NAN;
    private ?float $positive = null;
    private ?float $negative = null;
    private mixed $untyped = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getFNumber(): ?float
    {
        return $this->fNumber;
    }

    public function setFNumber(?float $fNumber): void
    {
        $this->fNumber = $fNumber;
    }

    public function getPositive(): ?float
    {
        return $this->positive;
    }

    public function setPositive(?float $positive): void
    {
        $this->positive = $positive;
    }

    public function getNegative(): ?float
    {
        return $this->negative;
    }

    public function setNegative(?float $negative): void
    {
        $this->negative = $negative;
    }

    public function getUntyped(): mixed
    {
        return $this->untyped;
    }

    public function setUntyped(mixed $untyped): void
    {
        $this->untyped = $untyped;
    }
}
