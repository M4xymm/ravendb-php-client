<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19385Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class DocIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from doc in docs.Docs select new { id = Id(doc) }";
        $this->storeAllFields(FieldStorage::yes());
    }
}
