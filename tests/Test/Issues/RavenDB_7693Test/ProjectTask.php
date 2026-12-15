<?php

namespace tests\RavenDB\Test\Issues\RavenDB_7693Test;

class ProjectTask
{
    private ?string $id = null;
    private ?string $property1 = null;
    private array $issues = [];

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getProperty1(): ?string
    {
        return $this->property1;
    }

    public function setProperty1(?string $property1): void
    {
        $this->property1 = $property1;
    }

    public function getIssues(): array
    {
        return $this->issues;
    }

    public function setIssues(array $issues): void
    {
        $this->issues = $issues;
    }
}
