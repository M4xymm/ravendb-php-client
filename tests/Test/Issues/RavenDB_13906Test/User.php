<?php

namespace tests\RavenDB\Test\Issues\RavenDB_13906Test;

class User
{
    private ?string $name = null;
    private ?Status $status = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }
}
