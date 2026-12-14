<?php

namespace tests\RavenDB\Test\Issues\RavenDB_1379Test;

class SomeEntity
{
    public ?string $id = null;

    public static function withId(string $id): SomeEntity
    {
        $entity = new SomeEntity();
        $entity->id = $id;
        return $entity;
    }
}
