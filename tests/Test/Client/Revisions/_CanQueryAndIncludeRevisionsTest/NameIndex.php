<?php

namespace tests\RavenDB\Test\Client\Revisions\_CanQueryAndIncludeRevisionsTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class NameIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from u in docs.Users select new { Name = u.name }";
    }
}
