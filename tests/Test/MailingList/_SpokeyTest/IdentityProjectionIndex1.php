<?php

namespace tests\RavenDB\Test\MailingList\_SpokeyTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class IdentityProjectionIndex1 extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from provider in docs.Provider1s select new { internalId = Id(provider), provider.name }";
        $this->store("internalId", FieldStorage::yes());
    }
}
