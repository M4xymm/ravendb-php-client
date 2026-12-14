<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17624Test;

use DateTime;

class Command
{
    private ?string $id = null;
    private ?DateTime $processedOn = null;
    private int $value = 0;

    public function __construct(int $value = 0)
    {
        $this->value = $value;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getProcessedOn(): ?DateTime
    {
        return $this->processedOn;
    }

    public function setProcessedOn(?DateTime $processedOn): void
    {
        $this->processedOn = $processedOn;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
    }
}
