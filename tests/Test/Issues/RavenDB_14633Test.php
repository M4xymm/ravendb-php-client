<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Constants\HttpStatusCode;
use RavenDB\Constants\PhpClient;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\TimeSeries\AppendOperation;
use RavenDB\Documents\Operations\TimeSeries\GetMultipleTimeSeriesCommand;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesBatchOperation;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesDetails;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesOperation;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesRange;
use RavenDB\Documents\Operations\TimeSeries\TimeSeriesRangeResult;
use RavenDB\Documents\Session\TimeSeries\TimeSeriesEntry;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_14633Test extends RemoteTestBase
{
    private const DOCUMENT_ID = "users/ayende";

    public function testCanGetAll(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $this->storeHeartrateSeries($store);

            $command = $this->executeGetAll($store, 0, PhpClient::INT_MAX_VALUE);
            $result = $command->getResult();

            $this->assertEquals(361, $result->getValues()["Heartrate"][0]->getTotalResults());
            $this->assertCount(1, $result->getValues());
            $this->assertCount(1, $result->getValues()["Heartrate"]);
            $this->assertCount(361, $result->getValues()["Heartrate"][0]->getEntries());
        } finally {
            $store->close();
        }
    }

    public function testCanGetAll_WithPaging(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            $command = $this->executeGetAll($store, 100, 200);
            $values = $command->getResult()->getValues();

            $this->assertCount(1, $values);
            $this->assertCount(1, $values["Heartrate"]);
            $this->assertCount(200, $values["Heartrate"][0]->getEntries());
            $this->assertEquals(DateUtils::addSeconds($baseLine, 100 * 10), $values["Heartrate"][0]->getEntries()[0]->getTimestamp());
            $this->assertEquals(DateUtils::addSeconds($baseLine, 299 * 10), $values["Heartrate"][0]->getEntries()[199]->getTimestamp());
        } finally {
            $store->close();
        }
    }

    public function testGetAllShouldReturnNotModifiedCode(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            for ($i = 0; $i < 3; $i++) {
                $command = $this->executeGetAll($store, 0, PhpClient::INT_MAX_VALUE);
                $values = $command->getResult()->getValues();

                $this->assertEquals(361, $values["Heartrate"][0]->getTotalResults());
                $this->assertCount(1, $values);
                $this->assertCount(1, $values["Heartrate"]);
                $this->assertCount(361, $values["Heartrate"][0]->getEntries());

                $this->assertEquals($i == 0 ? HttpStatusCode::OK : HttpStatusCode::NOT_MODIFIED, $command->getStatusCode());
            }

            $newEntryTimestamp = DateUtils::addMilliseconds(DateUtils::addSeconds($baseLine, 100), 50);
            $this->appendEntry($store, $newEntryTimestamp);

            $command = $this->executeGetAll($store, 0, PhpClient::INT_MAX_VALUE);
            $values = $command->getResult()->getValues();

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertEquals(362, $values["Heartrate"][0]->getTotalResults());
            $this->assertCount(1, $values);
            $this->assertCount(1, $values["Heartrate"]);
            $this->assertCount(362, $values["Heartrate"][0]->getEntries());
            $this->assertContainsEntry($values["Heartrate"][0], $newEntryTimestamp);
        } finally {
            $store->close();
        }
    }

    public function testGetAllShouldReturnNotModifiedCode_WithPaging(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            for ($i = 0; $i < 3; $i++) {
                $command = $this->executeGetAll($store, 100, 200);
                $values = $command->getResult()->getValues();

                $this->assertCount(1, $values);
                $this->assertCount(1, $values["Heartrate"]);
                $this->assertCount(200, $values["Heartrate"][0]->getEntries());
                $this->assertEquals(DateUtils::addSeconds($baseLine, 100 * 10), $values["Heartrate"][0]->getEntries()[0]->getTimestamp());

                $this->assertEquals($i == 0 ? HttpStatusCode::OK : HttpStatusCode::NOT_MODIFIED, $command->getStatusCode());
            }

            $newEntryTimestamp = DateUtils::addMilliseconds(DateUtils::addSeconds($baseLine, 2000), 50);
            $this->appendEntry($store, $newEntryTimestamp);

            $command = $this->executeGetAll($store, 100, 200);
            $values = $command->getResult()->getValues();

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertCount(1, $values);
            $this->assertCount(1, $values["Heartrate"]);
            $this->assertCount(200, $values["Heartrate"][0]->getEntries());
            $this->assertEquals(DateUtils::addSeconds($baseLine, 100 * 10), $values["Heartrate"][0]->getEntries()[0]->getTimestamp());
            $this->assertContainsEntry($values["Heartrate"][0], $newEntryTimestamp);

            $command = $this->executeGetAll($store, 101, 200);
            $values = $command->getResult()->getValues();

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertCount(1, $values);
            $this->assertCount(1, $values["Heartrate"]);
            $this->assertCount(200, $values["Heartrate"][0]->getEntries());
            $this->assertEquals(DateUtils::addSeconds($baseLine, 101 * 10), $values["Heartrate"][0]->getEntries()[0]->getTimestamp());
        } finally {
            $store->close();
        }
    }

    public function testCanGetRanges(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            $command = $this->executeGetRanges($store, $baseLine, 0, PhpClient::INT_MAX_VALUE);

            $this->assertFullRanges($command->getResult(), $baseLine);
            $this->assertNull($command->getResult()->getValues()["Heartrate"][0]->getTotalResults());
        } finally {
            $store->close();
        }
    }

    public function testCanGetRanges_WithPaging(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            $command = $this->executeGetRanges($store, $baseLine, 10, 150);

            $this->assertPagedRanges($command->getResult(), $baseLine);
            $this->assertNull($command->getResult()->getValues()["Heartrate"][0]->getTotalResults());
        } finally {
            $store->close();
        }
    }

    public function testGetRangesShouldReturnNotModifiedCode(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            for ($i = 0; $i < 3; $i++) {
                $command = $this->executeGetRanges($store, $baseLine, 0, PhpClient::INT_MAX_VALUE);

                $this->assertEquals($i == 0 ? HttpStatusCode::OK : HttpStatusCode::NOT_MODIFIED, $command->getStatusCode());
                $this->assertFullRanges($command->getResult(), $baseLine);
            }

            $newEntryTimestamp = DateUtils::addMilliseconds(DateUtils::addMinutes($baseLine, 5), 50);
            $this->appendEntry($store, $newEntryTimestamp);

            $command = $this->executeGetRanges($store, $baseLine, 0, PhpClient::INT_MAX_VALUE);

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertContainsEntry($command->getResult()->getValues()["Heartrate"][0], $newEntryTimestamp);
        } finally {
            $store->close();
        }
    }

    public function testGetRangesShouldReturnNotModifiedCode_WithPaging(): void
    {
        $store = $this->getDocumentStore("ts_a_14633_");
        try {
            $baseLine = $this->storeHeartrateSeries($store);

            for ($i = 0; $i < 3; $i++) {
                $command = $this->executeGetRanges($store, $baseLine, 10, 150);

                $this->assertEquals($i == 0 ? HttpStatusCode::OK : HttpStatusCode::NOT_MODIFIED, $command->getStatusCode());
                $this->assertPagedRanges($command->getResult(), $baseLine);
            }

            $newEntryTimestamp = DateUtils::addMilliseconds(DateUtils::addMinutes($baseLine, 15), 50);
            $this->appendEntry($store, $newEntryTimestamp);

            $command = $this->executeGetRanges($store, $baseLine, 10, 150);

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertContainsEntry($command->getResult()->getValues()["Heartrate"][1], $newEntryTimestamp);

            $command = $this->executeGetAll($store, 12, 150);

            $this->assertEquals(HttpStatusCode::OK, $command->getStatusCode());
            $this->assertEquals(DateUtils::addSeconds($baseLine, 12 * 10), $command->getResult()->getValues()["Heartrate"][0]->getEntries()[0]->getTimestamp());
        } finally {
            $store->close();
        }
    }

    private function storeHeartrateSeries(DocumentStore $store): DateTime
    {
        $session = $store->openSession();
        try {
            $session->store(new User(), self::DOCUMENT_ID);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

        $timeSeriesOp = new TimeSeriesOperation("Heartrate");
        for ($i = 0; $i <= 360; $i++) {
            $append = new AppendOperation();
            $append->setTag("watches/fitbit");
            $append->setTimestamp(DateUtils::addSeconds($baseLine, $i * 10));
            $append->setValues([59]);
            $timeSeriesOp->append($append);
        }

        $store->operations()->send(new TimeSeriesBatchOperation(self::DOCUMENT_ID, $timeSeriesOp));

        return $baseLine;
    }

    private function appendEntry(DocumentStore $store, DateTime $timestamp): void
    {
        $session = $store->openSession();
        try {
            $session->timeSeriesFor(self::DOCUMENT_ID, "Heartrate")->append($timestamp, [1000], "watches/apple");
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function executeGetAll(DocumentStore $store, int $start, int $pageSize): GetMultipleTimeSeriesCommand
    {
        $command = new GetMultipleTimeSeriesCommand(self::DOCUMENT_ID, [new TimeSeriesRange("Heartrate")], $start, $pageSize);
        $store->getRequestExecutor()->execute($command);
        return $command;
    }

    private function executeGetRanges(DocumentStore $store, DateTime $baseLine, int $start, int $pageSize): GetMultipleTimeSeriesCommand
    {
        $ranges = [
            new TimeSeriesRange("Heartrate", DateUtils::addMinutes($baseLine, 5), DateUtils::addMinutes($baseLine, 10)),
            new TimeSeriesRange("Heartrate", DateUtils::addMinutes($baseLine, 15), DateUtils::addMinutes($baseLine, 30)),
            new TimeSeriesRange("Heartrate", DateUtils::addMinutes($baseLine, 40), DateUtils::addMinutes($baseLine, 60)),
        ];

        $command = new GetMultipleTimeSeriesCommand(self::DOCUMENT_ID, $ranges, $start, $pageSize);
        $store->getRequestExecutor()->execute($command);
        return $command;
    }

    private function assertFullRanges(TimeSeriesDetails $details, DateTime $baseLine): void
    {
        $this->assertEquals(self::DOCUMENT_ID, $details->getId());
        $this->assertCount(1, $details->getValues());
        $this->assertCount(3, $details->getValues()["Heartrate"]);

        $this->assertRange($details->getValues()["Heartrate"][0], DateUtils::addMinutes($baseLine, 5), DateUtils::addMinutes($baseLine, 10), 31);
        $this->assertRange($details->getValues()["Heartrate"][1], DateUtils::addMinutes($baseLine, 15), DateUtils::addMinutes($baseLine, 30), 91);
        $this->assertRange($details->getValues()["Heartrate"][2], DateUtils::addMinutes($baseLine, 40), DateUtils::addMinutes($baseLine, 60), 121);
    }

    private function assertPagedRanges(TimeSeriesDetails $details, DateTime $baseLine): void
    {
        $this->assertEquals(self::DOCUMENT_ID, $details->getId());
        $this->assertCount(1, $details->getValues());
        $this->assertCount(3, $details->getValues()["Heartrate"]);

        $this->assertRange($details->getValues()["Heartrate"][0], DateUtils::addSeconds($baseLine, 6 * 60 + 40), DateUtils::addMinutes($baseLine, 10), 21);
        $this->assertRange($details->getValues()["Heartrate"][1], DateUtils::addMinutes($baseLine, 15), DateUtils::addMinutes($baseLine, 30), 91);
        $this->assertRange($details->getValues()["Heartrate"][2], DateUtils::addMinutes($baseLine, 40), DateUtils::addSeconds($baseLine, 46 * 60 + 10), 38);
    }

    private function assertRange(TimeSeriesRangeResult $range, DateTime $from, DateTime $to, int $entriesCount): void
    {
        $this->assertEquals($from, $range->getFrom());
        $this->assertEquals($to, $range->getTo());
        $this->assertCount($entriesCount, $range->getEntries());
        $this->assertEquals($from, $range->getEntries()[0]->getTimestamp());
        $this->assertEquals($to, $range->getEntries()[$entriesCount - 1]->getTimestamp());
    }

    private function assertContainsEntry(TimeSeriesRangeResult $range, DateTime $timestamp): void
    {
        $matching = array_filter(
            $range->getEntries()->getArrayCopy(),
            fn(TimeSeriesEntry $entry) => $entry->getValue() == 1000 && $entry->getTimestamp() == $timestamp
        );
        $this->assertNotEmpty($matching);
    }
}
