<?php

namespace tests\RavenDB\Test\Issues\_RavenDB1247Test;

class FooDocumentWithoutIdProperty
{
    public ?string $property1 = null;
    public int $property2 = 0;
}
