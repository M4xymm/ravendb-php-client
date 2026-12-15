<?php

namespace tests\RavenDB\Test\Client\_EmptyMapTest;

class DynamicItem
{
    private ?string $id = null;
    private ?\stdClass $extra = null;
    private ?\ArrayObject $bag = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getExtra(): ?\stdClass
    {
        return $this->extra;
    }

    public function setExtra(?\stdClass $extra): void
    {
        $this->extra = $extra;
    }

    public function getBag(): ?\ArrayObject
    {
        return $this->bag;
    }

    public function setBag(?\ArrayObject $bag): void
    {
        $this->bag = $bag;
    }
}
