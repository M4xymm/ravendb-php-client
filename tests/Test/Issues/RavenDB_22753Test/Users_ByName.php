<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22753Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\SearchEngineType;

class Users_ByName extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from u in docs.Users select new { name = u.name, lastName = u.lastName }";
        $this->setSearchEngineType(SearchEngineType::corax());
    }
}
