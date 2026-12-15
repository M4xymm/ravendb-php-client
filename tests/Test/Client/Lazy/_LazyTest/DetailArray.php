<?php

namespace tests\RavenDB\Test\Client\Lazy\_LazyTest;

use RavenDB\Type\TypedArray;

class DetailArray extends TypedArray
{
    public function __construct()
    {
        parent::__construct(Detail::class);
    }
}
