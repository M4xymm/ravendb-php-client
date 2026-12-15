<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9609Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class Companies_ByContact extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from c in docs.Companies select new { name = c.contact.name, c.phone }";
        $this->storeAllFields(FieldStorage::yes());
    }
}
