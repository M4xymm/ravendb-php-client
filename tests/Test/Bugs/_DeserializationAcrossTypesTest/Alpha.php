<?php

namespace tests\RavenDB\Test\Bugs\_DeserializationAcrossTypesTest;

class Alpha
{
    private ?string $foo = null;

    public function getFoo(): ?string
    {
        return $this->foo;
    }

    public function setFoo(?string $foo): void
    {
        $this->foo = $foo;
    }
}
