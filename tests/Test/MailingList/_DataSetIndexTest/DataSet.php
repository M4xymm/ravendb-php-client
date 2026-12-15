<?php

namespace tests\RavenDB\Test\MailingList\_DataSetIndexTest;

use DateTime;

class DataSet
{
    public ?string $id = null;
    public array $items = [];
    public ?string $stationId = null;
    public ?DateTime $date = null;
}
