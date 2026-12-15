<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4420Test;

class MyDocument
{
    public ?string $id = null;
    public ?MyEnum $myProperty = null;

    public static function create(MyEnum $myProperty): MyDocument
    {
        $document = new MyDocument();
        $document->myProperty = $myProperty;
        return $document;
    }
}
