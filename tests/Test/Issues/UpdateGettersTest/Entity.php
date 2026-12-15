<?php

namespace tests\RavenDB\Test\Issues\UpdateGettersTest;

class Entity
{
    private ?string $id = null;
    private ?string $property = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getProperty(): ?string
    {
        return $this->property;
    }

    public function setProperty(?string $property): void
    {
        $this->property = $property;
    }

    public function getGetter(): ?string
    {
        return $this->property;
    }
}
