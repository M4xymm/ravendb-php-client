<?php

namespace tests\RavenDB\Test\Client\Streaming\_QueryIntoStreamTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class EmployeeIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from doc in docs.Employees select new { doc.firstName }";
    }
}
