<?php

namespace tests\RavenDB\Test\Bugs\_DateTimeOffsetsTest;

use DateTimeInterface;

class EntityWithNullableDateTimeOffset
{
    private ?string $id = null;
    private ?DateTimeInterface $at = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getAt(): ?DateTimeInterface
    {
        return $this->at;
    }

    public function setAt(?DateTimeInterface $at): void
    {
        $this->at = $at;
    }
}
