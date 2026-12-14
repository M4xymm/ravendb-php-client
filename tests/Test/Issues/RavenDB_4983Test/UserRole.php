<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4983Test;

class UserRole
{
    public string $id;
    public ?string $name = null;

    public function __construct(?string $name = null)
    {
        $this->id = bin2hex(random_bytes(16));
        $this->name = $name;
    }
}
