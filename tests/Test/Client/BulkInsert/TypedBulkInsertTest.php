<?php

namespace tests\RavenDB\Test\Client\BulkInsert;

use DateTime;
use PHPUnit\Framework\Attributes\TestWith;
use RavenDB\Documents\Session\TimeSeries\TypedTimeSeriesEntry;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Client\TimeSeries\_TimeSeriesTypedSessionTest\HeartRateMeasure;

class TypedBulkInsertTest extends RemoteTestBase
{
    public function testCanCreateSimpleTimeSeries(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), "users/ayende");
            $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, "users/ayende", "HeartRateMeasures");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), HeartRateMeasure::create(59), "watches/fitbit");

            $entry = new TypedTimeSeriesEntry();
            $entry->setTimestamp(DateUtils::addMinutes($baseLine, 2));
            $entry->setValue(HeartRateMeasure::create(60));
            $timeSeries->append($entry);
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->typedTimeSeriesFor(HeartRateMeasure::class, "users/ayende")->get();
                $this->assertCount(2, $values);
                $this->assertEquals(59, $values[0]->getValue()->getHeartRate());
                $this->assertEquals("watches/fitbit", $values[0]->getTag());
                $this->assertEquals(DateUtils::addMinutes($baseLine, 1), $values[0]->getTimestamp());
                $this->assertEquals(60, $values[1]->getValue()->getHeartRate());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanCreateTimeSeriesWithoutPassingName(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), "users/ayende");
            $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, "users/ayende");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), HeartRateMeasure::create(59), "watches/fitbit");
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $names = $session->advanced()->getTimeSeriesFor($session->load(User::class, "users/ayende"));
                $this->assertEquals(["HeartRateMeasures"], $names);
                $value = $session->typedTimeSeriesFor(HeartRateMeasure::class, "users/ayende")->get()[0];
                $this->assertEquals(59, $value->getValue()->getHeartRate());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanDeleteTimestamp(): void
    {
        $store = $this->getDocumentStore("ts_b_typed_delete_timestamp");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentId = "users/ayende";

            $bulkInsert = $store->bulkInsert();
            $user = new User();
            $user->setName("Oren");
            $bulkInsert->store($user, $documentId);
            $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), HeartRateMeasure::create(59), "watches/fitbit");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 2), HeartRateMeasure::create(69), "watches/fitbit");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 3), HeartRateMeasure::create(79), "watches/fitbit");
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Oren");
                $session->store($user, $documentId);
                $session->timeSeriesFor($documentId, "Heartrate")->deleteAt(DateUtils::addMinutes($baseLine, 2));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $values = $session->timeSeriesFor($documentId, "Heartrate")->get();
                $this->assertCount(2, $values);
                $this->assertEquals([59], $values[0]->getValues());
                $this->assertEquals("watches/fitbit", $values[0]->getTag());
                $this->assertEquals(DateUtils::addMinutes($baseLine, 1), $values[0]->getTimestamp());
                $this->assertEquals([79], $values[1]->getValues());
                $this->assertEquals("watches/fitbit", $values[1]->getTag());
                $this->assertEquals(DateUtils::addMinutes($baseLine, 3), $values[1]->getTimestamp());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanStoreAndReadMultipleTimeseriesForDifferentDocuments(): void
    {
        $store = $this->getDocumentStore("ts_b_typed_multiple_docs");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentIds = ["users/ayende", "users/grisha"];

            $bulkInsert = $store->bulkInsert();
            foreach ($documentIds as $documentId) {
                $bulkInsert->store(new User(), $documentId);
                $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate");
                $timeSeries->append(DateUtils::addMinutes($baseLine, 1), HeartRateMeasure::create(59), "watches/fitbit");
                $timeSeries->close();
            }
            $bulkInsert->close();

            $bulkInsert = $store->bulkInsert();
            foreach ([[2, 61, "watches/fitbit"], [3, 62, "watches/apple-watch"]] as [$minutes, $value, $tag]) {
                foreach ($documentIds as $documentId) {
                    $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate");
                    $entry = new TypedTimeSeriesEntry();
                    $entry->setTimestamp(DateUtils::addMinutes($baseLine, $minutes));
                    $entry->setTag($tag);
                    $entry->setValue(HeartRateMeasure::create($value));
                    $timeSeries->append($entry);
                    $timeSeries->close();
                }
            }
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                foreach ($documentIds as $documentId) {
                    $values = $session->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate")->get();
                    $this->assertCount(3, $values);

                    $this->assertEquals(59, $values[0]->getValue()->getHeartRate());
                    $this->assertEquals("watches/fitbit", $values[0]->getTag());
                    $this->assertEquals(DateUtils::addMinutes($baseLine, 1), $values[0]->getTimestamp());

                    $this->assertEquals(61, $values[1]->getValue()->getHeartRate());
                    $this->assertEquals("watches/fitbit", $values[1]->getTag());
                    $this->assertEquals(DateUtils::addMinutes($baseLine, 2), $values[1]->getTimestamp());

                    $this->assertEquals(62, $values[2]->getValue()->getHeartRate());
                    $this->assertEquals("watches/apple-watch", $values[2]->getTag());
                    $this->assertEquals(DateUtils::addMinutes($baseLine, 3), $values[2]->getTimestamp());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[TestWith([128])]
    #[TestWith([1024])]
    #[TestWith([10 * 1024])]
    #[TestWith([100 * 1024])]
    public function testCanAppendALotOfTimeSeries(int $numberOfMeasures): void
    {
        $store = $this->getDocumentStore("ts_b_typed_a_lot");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentId = "users/ayende";

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), $documentId);
            $timeSeries = $bulkInsert->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate");
            for ($i = 0; $i < $numberOfMeasures; $i++) {
                $timeSeries->append(DateUtils::addMinutes($baseLine, $i), HeartRateMeasure::create($i + 1), "watches/fitbit");
            }
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->typedTimeSeriesFor(HeartRateMeasure::class, $documentId, "Heartrate")->get();
                $this->assertCount($numberOfMeasures, $values);
                for ($i = 0; $i < $numberOfMeasures; $i++) {
                    $this->assertEquals(DateUtils::addMinutes($baseLine, $i), $values[$i]->getTimestamp());
                    $this->assertEquals($i + 1, $values[$i]->getValue()->getHeartRate());
                }
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $names = $session->advanced()->getTimeSeriesFor($session->load(User::class, $documentId));
                $this->assertEquals(["Heartrate"], $names);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
