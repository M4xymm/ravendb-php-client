<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4300Test;

class Example
{
    public ?string $id = null;
    public ?string $name = null;

    public static function create(string $name): Example
    {
        $example = new Example();
        $example->name = $name;
        return $example;
    }
}
