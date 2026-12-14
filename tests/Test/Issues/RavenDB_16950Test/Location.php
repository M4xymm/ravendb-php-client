<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16950Test;

class Location
{
    private float $latitude = 0;
    private float $longitude = 0;

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(float $longitude): void
    {
        $this->longitude = $longitude;
    }
}
