<?php

namespace tests\RavenDB\Test\MailingList\_Stacey2Test;

class Root
{
    private ?string $id = null;
    private ?Bridge $bridge = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getBridge(): ?Bridge
    {
        return $this->bridge;
    }

    public function setBridge(?Bridge $bridge): void
    {
        $this->bridge = $bridge;
    }
}
