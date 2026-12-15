<?php

namespace tests\RavenDB\Test\MailingList\_ProjectingIdFromNestedClassTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class Documents_TestIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from d in docs.Documents select new { id = Id(d) }";
        $this->storeAllFields(FieldStorage::yes());
    }
}
