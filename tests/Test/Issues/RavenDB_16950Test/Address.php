<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16950Test;

class Address
{
    private ?Location $location = null;

    public function getLocation(): ?Location
    {
        return $this->location;
    }

    public function setLocation(?Location $location): void
    {
        $this->location = $location;
    }
}
