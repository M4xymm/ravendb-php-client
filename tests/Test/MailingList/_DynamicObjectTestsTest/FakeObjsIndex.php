<?php

namespace tests\RavenDB\Test\MailingList\_DynamicObjectTestsTest;

use RavenDB\Documents\Indexes\AbstractMultiMapIndexCreationTask;

class FakeObjsIndex extends AbstractMultiMapIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->addMap("from ea in docs.FinalFakeObjs select new { id = Id(ea), ea.subject, ea.configName, ea.recordNum, ea.responsibleGroupId, ea.dateCreated, ea.dateDue, ea.dateClosed }");
    }
}
