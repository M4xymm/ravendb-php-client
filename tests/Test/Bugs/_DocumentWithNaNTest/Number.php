<?php

namespace tests\RavenDB\Test\Bugs\_DocumentWithNaNTest;

use Symfony\Component\Serializer\Attribute\SerializedName;

class Number
{
    private ?string $id = null;
    private ?float $fNumber = NAN;
    private ?float $positive = null;
    private ?float $negative = null;
    private mixed $untyped = null;
    #[SerializedName('Renamed')]
    private ?float $renamed = null;
    /** @var float[] */
    private array $values = [];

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

    public function getRenamed(): ?float
    {
        return $this->renamed;
    }

    public function setRenamed(?float $renamed): void
    {
        $this->renamed = $renamed;
    }

    public function getValues(): array
    {
        return $this->values;
    }

    public function setValues(array $values): void
    {
        $this->values = $values;
    }
}
