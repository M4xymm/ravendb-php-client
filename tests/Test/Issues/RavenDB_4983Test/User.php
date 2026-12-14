<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4983Test;

class User
{
    public string $id;
    public ?string $name = null;
    public array $userRoles = [];

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(16));
    }
}
