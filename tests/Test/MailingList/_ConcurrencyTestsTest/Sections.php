<?php

namespace tests\RavenDB\Test\MailingList\_ConcurrencyTestsTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class Sections extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = 'from user in docs.Users select new { _ = LoadDocument(user.addressId, "Users") }';
    }
}
