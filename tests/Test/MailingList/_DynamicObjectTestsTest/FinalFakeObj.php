<?php

namespace tests\RavenDB\Test\MailingList\_DynamicObjectTestsTest;

use DateTime;

class FinalFakeObj
{
    public ?string $id = null;
    public ?string $recordNum = null;
    public ?string $configName = "FinalFakeObj";
    public ?string $subject = null;
    public ?string $responsibleGroupId = null;
    public ?string $originatorUserId = null;
    public ?string $coordinatorUserId = null;
    public ?DateTime $dateCreated = null;
    public ?DateTime $dateDue = null;
    public ?DateTime $dateClosed = null;
    public ?array $lastUpdatedBy = null;
}
