<?php

namespace tests\RavenDB\Test\Issues\_RavenDB1247Test;

class FooDocumentWithIdProperty
{
    private ?string $id = null;
    private ?string $property1 = null;
    private int $property2 = 0;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getProperty1(): ?string
    {
        return $this->property1;
    }

    public function setProperty1(?string $property1): void
    {
        $this->property1 = $property1;
    }

    public function getProperty2(): int
    {
        return $this->property2;
    }

    public function setProperty2(int $property2): void
    {
        $this->property2 = $property2;
    }
}
