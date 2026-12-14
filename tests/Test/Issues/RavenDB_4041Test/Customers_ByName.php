<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4041Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class Customers_ByName extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from customer in docs.Customers select new { customer.name }";
    }
}
