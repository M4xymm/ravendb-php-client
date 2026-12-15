<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3302Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class TicketTimerIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from ticket in docs.Tickets select new { ticket.locationId, ticket.dateUpdated, criticalDate = ticket.dateUpdated.AddMonths(3) }";
        $this->storeAllFields(FieldStorage::yes());
    }
}
