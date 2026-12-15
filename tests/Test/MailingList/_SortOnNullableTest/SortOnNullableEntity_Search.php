<?php

namespace tests\RavenDB\Test\MailingList\_SortOnNullableTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;

class SortOnNullableEntity_Search extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from d in docs.SortOnNullableEntities select new { text = d.text, num = d.num }";
        $this->index("text", FieldIndexing::search());
        $this->index("num", FieldIndexing::default());
    }
}
