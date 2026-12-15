<?php

namespace tests\RavenDB\Test\Issues\RavenDB_17708Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class MyEntityIndexWithStore extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from e in docs.MyEntities select new { Id = e.id, details_description = e.name + \"abc\", details_value = e.details.value + 2137 }";

        $this->store("details_description", FieldStorage::yes());
        $this->store("details_value", FieldStorage::yes());
    }
}
