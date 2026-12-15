<?php

namespace tests\RavenDB\Test\Bugs\_DateRangesTest;

use DateTime;

class Record
{
    private ?string $id = null;
    private ?DateTime $date = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getDate(): ?DateTime
    {
        return $this->date;
    }

    public function setDate(?DateTime $date): void
    {
        $this->date = $date;
    }
}
