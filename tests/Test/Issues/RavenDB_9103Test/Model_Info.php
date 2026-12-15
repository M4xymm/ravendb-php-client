<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9103Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class Model_Info extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "docs.Models.Select(x => new { x.name, x.group })";
        $this->storeAllFields(FieldStorage::yes());
    }
}
