<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10329Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class UsersIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from doc in docs.Users select new { doc.Name, doc.Group }";
    }
}
