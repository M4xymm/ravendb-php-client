<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17708Test;

class MyEntity
{
    public ?string $id = null;
    public ?string $name = null;
    public EntityDetails $details;

    public function __construct()
    {
        $this->details = new EntityDetails();
    }
}
