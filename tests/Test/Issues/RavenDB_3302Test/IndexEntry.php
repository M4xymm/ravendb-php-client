<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3302Test;

class IndexEntry
{
    private ?string $locationId = null;
    private ?\DateTime $dateUpdated = null;
    private ?\DateTime $criticalDate = null;

    public function getLocationId(): ?string
    {
        return $this->locationId;
    }

    public function setLocationId(?string $locationId): void
    {
        $this->locationId = $locationId;
    }

    public function getDateUpdated(): ?\DateTime
    {
        return $this->dateUpdated;
    }

    public function setDateUpdated(?\DateTime $dateUpdated): void
    {
        $this->dateUpdated = $dateUpdated;
    }

    public function getCriticalDate(): ?\DateTime
    {
        return $this->criticalDate;
    }

    public function setCriticalDate(?\DateTime $criticalDate): void
    {
        $this->criticalDate = $criticalDate;
    }
}
