<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10568Test;

class Document
{
    public ?string $id = null;

    public static function withId(string $id): Document
    {
        $document = new Document();
        $document->id = $id;
        return $document;
    }
}
