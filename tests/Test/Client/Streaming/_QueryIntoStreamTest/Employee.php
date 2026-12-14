<?php

namespace tests\RavenDB\Test\Client\Streaming\_QueryIntoStreamTest;

class Employee
{
    public ?string $firstName = null;

    public function __construct(?string $firstName = null)
    {
        $this->firstName = $firstName;
    }
}
