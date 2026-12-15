<?php

namespace tests\RavenDB\Test\Issues\RavenDB_2907Test;

class Foo
{
    public ?string $id = null;
    public array $barIdInKey = [];
    public array $barIdInValue = [];
}
