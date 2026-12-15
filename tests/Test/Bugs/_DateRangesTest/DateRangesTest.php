<?php

namespace tests\RavenDB\Test\Bugs\_DateRangesTest;

use DateTime;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use tests\RavenDB\RemoteTestBase;

class DateRangesTest extends RemoteTestBase
{
    public function testCanQueryByDate(): void
    {
        $store = $this->getDocumentStore("t18_date_ranges");
        try {
            $session = $store->openSession();
            try {
                $record = new Record();
                $record->setDate(new DateTime("2001-01-01"));
                $session->store($record);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $indexDefinition = new IndexDefinition();
            $indexDefinition->setName("Date");
            $indexDefinition->setMaps(["from doc in docs select new { doc.date }"]);
            $store->maintenance()->send(new PutIndexesOperation($indexDefinition));

            $session = $store->openSession();
            try {
                $result = $session->advanced()->documentQuery(Record::class, "Date")
                    ->whereEquals("date", new DateTime("2001-01-01"))
                    ->waitForNonStaleResults()
                    ->toList();

                $this->assertCount(1, $result);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
