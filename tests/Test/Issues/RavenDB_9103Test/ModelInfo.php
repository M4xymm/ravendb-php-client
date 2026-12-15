<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9103Test;

class ModelInfo
{
    private ?string $name = null;
    private ?string $group = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getGroup(): ?string
    {
        return $this->group;
    }

    public function setGroup(?string $group): void
    {
        $this->group = $group;
    }
}
