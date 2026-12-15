<?php

namespace tests\RavenDB\Test\MailingList\_DynamicObjectTestsTest;

use DateInterval;
use DateTime;
use tests\RavenDB\RemoteTestBase;

class DynamicObjectTestsTest extends RemoteTestBase
{
    public function testGetAllRecordsWithOutXtraFields(): void
    {
        $store = $this->getDocumentStore("t18_dynamic_object");
        try {
            (new FakeObjsIndex())->execute($store);

            $session = $store->openSession();
            try {
                $today = new DateTime("today");
                for ($i = 0; $i < 50; $i++) {
                    $record = new FinalFakeObj();
                    $record->recordNum = "CA-" . $i;
                    $record->subject = "Testing Record " . $i;
                    $record->dateCreated = clone $today;
                    $record->dateDue = (clone $today)->add(new DateInterval("P" . ($i + 1) . "D"));
                    $record->responsibleGroupId = "mb1123";
                    $record->originatorUserId = "mb1123";
                    $record->coordinatorUserId = "mb1123";
                    $record->lastUpdatedBy = ["id" => "mb1123", "name" => "mbriggs"];
                    $session->store($record);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $this->assertEquals(50, $session->query(FinalFakeObj::class)->count());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
