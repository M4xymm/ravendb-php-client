<?php

namespace tests\RavenDB\Test\Issues\RavenDB820Test;

class Foo
{
    private ?string $id = null;
    private ?string $first = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getFirst(): ?string
    {
        return $this->first;
    }

    public function setFirst(?string $first): void
    {
        $this->first = $first;
    }
}
