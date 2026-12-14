<?php

namespace tests\RavenDB\Test\Client\Queries\_InQueryTest;

use DateTime;

class Foo
{
    public ?string $id = null;
    public ?DateTime $date = null;

    public function __construct(?DateTime $date = null)
    {
        $this->date = $date;
    }
}
