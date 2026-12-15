<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4729Test;

class TestUser
{
    private ?string $firstName = null;

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): void
    {
        $this->firstName = $firstName;
    }
}
