<?php

namespace tests\RavenDB\Test\Faceted\_DistinctAndFacetsTest;

class Book
{
    public ?string $author = null;
    public ?string $category = null;
    /** @var Tag[] */
    public array $tags = [];
}
