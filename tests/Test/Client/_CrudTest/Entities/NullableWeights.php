<?php

namespace tests\RavenDB\Test\Client\_CrudTest\Entities;

class NullableWeights
{
    public ?int $freshDays = null;
    public ?int $grossWeight = null;
    public ?int $netWeight = null;
}
