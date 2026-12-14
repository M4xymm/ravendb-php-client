<?php

namespace tests\RavenDB\Test\Bugs\_CanDetectChangesTest;

class ByteArraySample
{
    private ?string $id = null;
    private ?array $bytes = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getBytes(): ?array
    {
        return $this->bytes;
    }

    public function setBytes(?array $bytes): void
    {
        $this->bytes = $bytes;
    }
}
