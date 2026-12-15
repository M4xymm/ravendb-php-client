<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17708Test;

class MyEntityDto
{
    public ?string $id = null;
    public ?string $name = null;
    public ?string $details_description = null;
    public mixed $details_value = 0;
}
