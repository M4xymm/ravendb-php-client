<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4420Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class MyIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from s in docs.MyDocuments select new { s.myProperty }";
    }
}
