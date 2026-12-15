<?php

namespace tests\RavenDB\Test\Issues\RavenDB_18373Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class Simple_Map_Index extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from c in docs.TestObjs select new { name = \"\" }";
    }
}
