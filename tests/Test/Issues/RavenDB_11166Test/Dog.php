<?php

namespace tests\RavenDB\Test\Issues\RavenDB_11166Test;

class Dog
{
    private ?string $id = null;
    private ?string $name = null;
    private ?string $owner = null;

    public function __construct(?string $name = null, ?string $owner = null)
    {
        $this->name = $name;
        $this->owner = $owner;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getOwner(): ?string
    {
        return $this->owner;
    }

    public function setOwner(?string $owner): void
    {
        $this->owner = $owner;
    }
}
