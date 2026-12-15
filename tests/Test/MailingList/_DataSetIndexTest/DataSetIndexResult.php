<?php

namespace tests\RavenDB\Test\MailingList\_DataSetIndexTest;

class DataSetIndexResult
{
    private ?string $songId = null;
    private ?string $setId = null;
    private ?array $attributes = null;

    public function getSongId(): ?string
    {
        return $this->songId;
    }

    public function setSongId(?string $songId): void
    {
        $this->songId = $songId;
    }

    public function getSetId(): ?string
    {
        return $this->setId;
    }

    public function setSetId(?string $setId): void
    {
        $this->setId = $setId;
    }

    public function getAttributes(): ?array
    {
        return $this->attributes;
    }

    public function setAttributes(?array $attributes): void
    {
        $this->attributes = $attributes;
    }
}
