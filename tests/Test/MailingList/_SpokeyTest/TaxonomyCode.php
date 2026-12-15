<?php

namespace tests\RavenDB\Test\MailingList\_SpokeyTest;

use DateTime;

class TaxonomyCode extends Reference
{
    public ?string $code = null;
    public ?DateTime $effectiveFrom = null;
    public ?DateTime $effectiveThrough = null;
}
