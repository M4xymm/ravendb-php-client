<?php

namespace tests\RavenDB\Test\MailingList\_MichaTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class EntityEntityIdPatch extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from doc in docs.Entities select new { doc.label }";
    }
}
