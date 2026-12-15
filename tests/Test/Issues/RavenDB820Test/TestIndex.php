<?php

namespace tests\RavenDB\Test\Issues\RavenDB820Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;
use RavenDB\Documents\Indexes\FieldStorage;

class TestIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from doc in docs.Foos select new { query = new object[] { doc.first } }";
        $this->index("query", FieldIndexing::search());
        $this->store("query", FieldStorage::yes());
    }
}
