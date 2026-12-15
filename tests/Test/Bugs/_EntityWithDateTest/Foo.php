<?php

namespace tests\RavenDB\Test\Bugs\_EntityWithDateTest;

use DateTimeInterface;

class Foo
{
    private ?string $id = null;
    private ?DateTimeInterface $createdAt = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getCreatedAt(): ?DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeInterface $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}
