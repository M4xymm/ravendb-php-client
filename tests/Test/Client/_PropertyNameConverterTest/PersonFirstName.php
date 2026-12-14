<?php

namespace tests\RavenDB\Test\Client\_PropertyNameConverterTest;

class PersonFirstName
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
