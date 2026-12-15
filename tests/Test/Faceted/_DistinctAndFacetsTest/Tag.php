<?php

namespace tests\RavenDB\Test\Faceted\_DistinctAndFacetsTest;

class Tag
{
    public function __construct(
        public ?string $name = null,
        public bool $primary = false,
    ) {
    }
}
