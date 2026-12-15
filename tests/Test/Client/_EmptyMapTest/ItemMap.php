<?php

namespace tests\RavenDB\Test\Client\_EmptyMapTest;

use RavenDB\Type\TypedMap;

class ItemMap extends TypedMap
{
    public function __construct()
    {
        parent::__construct(Item::class);
    }
}
