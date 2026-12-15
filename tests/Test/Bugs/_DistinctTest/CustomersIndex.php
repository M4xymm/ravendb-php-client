<?php

namespace tests\RavenDB\Test\Bugs\_DistinctTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class CustomersIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from customer in docs.Customers select new { customer.occupation, customer.customerId }";
        $this->store("occupation", FieldStorage::yes());
        $this->store("customerId", FieldStorage::yes());
    }
}
