<?php

namespace tests\RavenDB\Test\Client\_BlittableVectorIntegrationTest;

use RavenDB\Documents\RavenVector;

class User
{
    private ?string $id = null;
    private ?RavenVector $vector = null;
    private ?RavenVector $copiedVector = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getVector(): ?RavenVector
    {
        return $this->vector;
    }

    public function setVector(?RavenVector $vector): void
    {
        $this->vector = $vector;
    }

    public function getCopiedVector(): ?RavenVector
    {
        return $this->copiedVector;
    }

    public function setCopiedVector(?RavenVector $copiedVector): void
    {
        $this->copiedVector = $copiedVector;
    }
}
