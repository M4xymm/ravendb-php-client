<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3276Test;

class TestEntity
{
    private ?string $id = null;
    private ?array $items = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getItems(): ?array
    {
        return $this->items;
    }

    public function setItems(?array $items): void
    {
        $this->items = $items;
    }
}
