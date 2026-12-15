<?php

namespace tests\RavenDB\Test\Bugs\_CreatingIndexesTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class AllDocs2 extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from doc in docs select new { x = 2 }";
    }
}
