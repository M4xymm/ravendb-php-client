<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4300Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;

class ExampleIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from v in docs.Examples select new { v.name }";
        $this->index("name", FieldIndexing::search());
    }
}
