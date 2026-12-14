<?php

namespace tests\RavenDB\Test\Bugs\_CanSaveUpdateAndReadTest;

class Event
{
    private ?string $id = null;
    private bool $happy = false;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function isHappy(): bool
    {
        return $this->happy;
    }

    public function setHappy(bool $happy): void
    {
        $this->happy = $happy;
    }
}
