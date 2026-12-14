<?php

namespace tests\RavenDB\Test\Client\Revisions\_CanQueryAndIncludeRevisionsTest;

class User
{
    private ?string $name = null;
    private ?string $changeVector = null;
    private ?string $firstRevision = null;
    private ?string $secondRevision = null;
    private ?string $thirdRevision = null;
    private ?array $changeVectors = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getChangeVector(): ?string
    {
        return $this->changeVector;
    }

    public function setChangeVector(?string $changeVector): void
    {
        $this->changeVector = $changeVector;
    }

    public function getFirstRevision(): ?string
    {
        return $this->firstRevision;
    }

    public function setFirstRevision(?string $firstRevision): void
    {
        $this->firstRevision = $firstRevision;
    }

    public function getSecondRevision(): ?string
    {
        return $this->secondRevision;
    }

    public function setSecondRevision(?string $secondRevision): void
    {
        $this->secondRevision = $secondRevision;
    }

    public function getThirdRevision(): ?string
    {
        return $this->thirdRevision;
    }

    public function setThirdRevision(?string $thirdRevision): void
    {
        $this->thirdRevision = $thirdRevision;
    }

    public function getChangeVectors(): ?array
    {
        return $this->changeVectors;
    }

    public function setChangeVectors(?array $changeVectors): void
    {
        $this->changeVectors = $changeVectors;
    }
}
