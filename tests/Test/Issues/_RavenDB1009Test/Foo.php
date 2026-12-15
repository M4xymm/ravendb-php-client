<?php

namespace tests\RavenDB\Test\Issues\_RavenDB1009Test;

class Foo
{
    private ?array $hash = null;

    public function getHash(): ?array
    {
        return $this->hash;
    }

    public function setHash(?array $hash): void
    {
        $this->hash = $hash;
    }
}
