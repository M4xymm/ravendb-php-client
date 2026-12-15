<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17708Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;

class MyEntityIndexWithoutStore extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from e in docs.MyEntities select new { Id = e.id, Search = new object[] { e.name, e.details.description } }";

        $this->index("Search", FieldIndexing::search());
    }
}
