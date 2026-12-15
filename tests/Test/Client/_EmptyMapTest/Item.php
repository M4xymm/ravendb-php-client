<?php

namespace tests\RavenDB\Test\Client\_EmptyMapTest;

use RavenDB\Type\ObjectMap;

class Item
{
    private ?string $id = null;
    private ?ObjectMap $attributes = null;
    private ?ItemMap $children = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getAttributes(): ?ObjectMap
    {
        return $this->attributes;
    }

    public function setAttributes(?ObjectMap $attributes): void
    {
        $this->attributes = $attributes;
    }

    public function getChildren(): ?ItemMap
    {
        return $this->children;
    }

    public function setChildren(?ItemMap $children): void
    {
        $this->children = $children;
    }
}
