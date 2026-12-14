<?php

namespace tests\RavenDB\Test\Issues\RavenDB_25368Test;

class TestObjV1
{
    private ?string $id = null;
    private ?string $version = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function setVersion(?string $version): void
    {
        $this->version = $version;
    }
}
