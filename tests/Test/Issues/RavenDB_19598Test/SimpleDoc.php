<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19598Test;

class SimpleDoc
{
    public ?string $id = null;
    public ?string $name = null;

    public static function create(string $id, string $name): SimpleDoc
    {
        $doc = new SimpleDoc();
        $doc->id = $id;
        $doc->name = $name;
        return $doc;
    }
}
