<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16950Test;

class Order
{
    private ?string $id = null;
    private ?Address $shipTo = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getShipTo(): ?Address
    {
        return $this->shipTo;
    }

    public function setShipTo(?Address $shipTo): void
    {
        $this->shipTo = $shipTo;
    }
}
