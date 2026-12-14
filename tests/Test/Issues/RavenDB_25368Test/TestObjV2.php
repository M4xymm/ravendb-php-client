<?php

namespace tests\RavenDB\Test\Issues\RavenDB_25368Test;

use DateTime;

class TestObjV2
{
    private ?string $id = null;
    private ?DateTime $createdDate = null;
    private ?string $createdByUserName = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getCreatedDate(): ?DateTime
    {
        return $this->createdDate;
    }

    public function setCreatedDate(?DateTime $createdDate): void
    {
        $this->createdDate = $createdDate;
    }

    public function getCreatedByUserName(): ?string
    {
        return $this->createdByUserName;
    }

    public function setCreatedByUserName(?string $createdByUserName): void
    {
        $this->createdByUserName = $createdByUserName;
    }
}
