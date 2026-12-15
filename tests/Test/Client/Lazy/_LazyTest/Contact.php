<?php

namespace tests\RavenDB\Test\Client\Lazy\_LazyTest;

class Contact
{
    private ?string $id = null;
    private ?string $name = null;
    private array $detailIds = [];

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

    public function getDetailIds(): array
    {
        return $this->detailIds;
    }

    public function setDetailIds(array $detailIds): void
    {
        $this->detailIds = $detailIds;
    }
}
