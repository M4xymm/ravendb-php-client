<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4708Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class ProfileByName extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from doc in docs.Profiles select new { doc.name }";
    }
}
