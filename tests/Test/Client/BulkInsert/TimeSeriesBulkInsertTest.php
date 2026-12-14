<?php

namespace tests\RavenDB\Test\Client\BulkInsert;

use DateTime;
use PHPUnit\Framework\Attributes\TestWith;
use RavenDB\Exceptions\Documents\BulkInsert\BulkInsertInvalidOperationException;
use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class TimeSeriesBulkInsertTest extends RemoteTestBase
{
    public function testCanCreateSimpleTimeSeries(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $bulkInsert = $store->bulkInsert();
            $user = new User();
            $user->setName("Oren");
            $bulkInsert->store($user, "users/ayende");

            $timeSeries = $bulkInsert->timeSeriesFor("users/ayende", "Heartrate");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), 59, "watches/fitbit");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 2), [60, 61]);
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->timeSeriesFor("users/ayende", "Heartrate")->get();
                $this->assertCount(2, $values);
                $this->assertEquals([59], $values[0]->getValues());
                $this->assertEquals("watches/fitbit", $values[0]->getTag());
                $this->assertEquals(DateUtils::addMinutes($baseLine, 1), $values[0]->getTimestamp());
                $this->assertEquals([60, 61], $values[1]->getValues());
                $this->assertNull($values[1]->getTag());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanStoreLargeNumberOfValues(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), "users/ayende");
            $timeSeries = $bulkInsert->timeSeriesFor("users/ayende", "Heartrate");
            for ($i = 0; $i < 3000; $i++) {
                $timeSeries->append(DateUtils::addSeconds($baseLine, $i), $i, "watches/fitbit");
            }
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->timeSeriesFor("users/ayende", "Heartrate")->get(start: 0, pageSize: 5000);
                $this->assertCount(3000, $values);
                $this->assertEquals([2999], $values[2999]->getValues());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testErrorHandling(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $errorMessage = "There is an already running time series operation, did you forget to close it?";

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), "users/ayende");
            $timeSeries = $bulkInsert->timeSeriesFor("users/ayende", "Heartrate");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), 59, "watches/fitbit");

            $actions = [
                fn() => $bulkInsert->store(new User()),
                fn() => $bulkInsert->countersFor("test")->increment("1", 1),
                fn() => $bulkInsert->timeSeriesFor("users/ayende", "Pulse"),
                fn() => $bulkInsert->timeSeriesFor("users/ayende", "Heartrate"),
            ];
            foreach ($actions as $action) {
                try {
                    $action();
                    $this->fail("Should have thrown");
                } catch (BulkInsertInvalidOperationException $e) {
                    $this->assertStringContainsString($errorMessage, $e->getMessage());
                }
            }

            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->timeSeriesFor("users/ayende", "Heartrate")->get();
                $this->assertCount(1, $values);
                $this->assertEquals([59], $values[0]->getValues());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanHaveBulkInsertWithDocumentsAndAttachmentAndCountersAndTimeSeries(): void
    {
        $store = $this->getDocumentStore();
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $bulkInsert = $store->bulkInsert();
            for ($i = 0; $i < 10; $i++) {
                $id = "users/" . $i;
                $bulkInsert->store(new User(), $id);
                $bulkInsert->attachmentsFor($id)->store("photo", "image" . $i);
                $bulkInsert->countersFor($id)->increment("likes", $i);
                $timeSeries = $bulkInsert->timeSeriesFor($id, "Heartrate");
                $timeSeries->append(DateUtils::addMinutes($baseLine, 1), $i);
                $timeSeries->close();
            }
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                for ($i = 0; $i < 10; $i++) {
                    $id = "users/" . $i;
                    $this->assertEquals("image" . $i, $session->advanced()->attachments()->get($id, "photo")->getData());
                    $this->assertEquals($i, $session->countersFor($id)->get("likes"));
                    $this->assertEquals([$i], $session->timeSeriesFor($id, "Heartrate")->get()[0]->getValues());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCreateTimeSeriesWithInvalidNameShouldThrow(): void
    {
        $store = $this->getDocumentStore();
        try {
            $bulkInsert = $store->bulkInsert();
            $this->expectException(IllegalArgumentException::class);
            $this->expectExceptionMessage("Time Series name cannot start with INC: prefix");
            $bulkInsert->timeSeriesFor("users/1", "INC:Heartrate");
        } finally {
            $store->close();
        }
    }

    public function testCanDeleteTimestamp(): void
    {
        $store = $this->getDocumentStore("ts_b_delete_timestamp");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentId = "users/ayende";

            $bulkInsert = $store->bulkInsert();
            $user = new User();
            $user->setName("Oren");
            $bulkInsert->store($user, $documentId);
            $timeSeries = $bulkInsert->timeSeriesFor($documentId, "Heartrate");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 1), 59, "watches/fitbit");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 2), 69, "watches/fitbit");
            $timeSeries->append(DateUtils::addMinutes($baseLine, 3), 79, "watches/fitbit");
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

    public function testDocumentsChangeVectorShouldBeUpdatedAfterAddingNewTimeSeries(): void
    {
        $store = $this->getDocumentStore("ts_b_change_vector");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            for ($round = 0; $round < 2; $round++) {
                $bulkInsert = $store->bulkInsert();
                for ($i = 1; $i <= 5; $i++) {
                    $id = "users/" . $i;
                    $user = new User();
                    $user->setName("Oren");
                    $bulkInsert->store($user, $id);
                    $timeSeries = $bulkInsert->timeSeriesFor($id, "Heartrate");
                    $timeSeries->append(DateUtils::addMinutes($baseLine, 1), [59], "watches/fitbit");
                    $timeSeries->close();
                }
                $bulkInsert->close();
            }

            $changeVectors = [];
            $bulkInsert = $store->bulkInsert();
            $session = $store->openSession();
            try {
                for ($i = 2; $i < 5; $i++) {
                    $id = "users/" . $i;
                    $changeVectors[$id] = $session->advanced()->getChangeVectorFor($session->load(User::class, $id));
                    $timeSeries = $bulkInsert->timeSeriesFor($id, "Nasdaq");
                    $timeSeries->append(DateUtils::addMinutes($baseLine, 1), 4012.5, "web");
                    $timeSeries->close();
                }
            } finally {
                $session->close();
                $bulkInsert->close();
            }

            $session = $store->openSession();
            try {
                foreach ($changeVectors as $id => $oldChangeVector) {
                    $changeVector = $session->advanced()->getChangeVectorFor($session->load(User::class, $id));
                    $this->assertGreaterThan(self::etagOf($oldChangeVector), self::etagOf($changeVector));
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanStoreAndReadMultipleTimeseriesForDifferentDocuments(): void
    {
        $store = $this->getDocumentStore("ts_b_multiple_docs");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentIds = ["users/ayende", "users/grisha"];

            $bulkInsert = $store->bulkInsert();
            foreach ($documentIds as $documentId) {
                $bulkInsert->store(new User(), $documentId);
                $timeSeries = $bulkInsert->timeSeriesFor($documentId, "Heartrate");
                $timeSeries->append(DateUtils::addMinutes($baseLine, 1), [59], "watches/fitbit");
                $timeSeries->close();
            }
            $bulkInsert->close();

            $bulkInsert = $store->bulkInsert();
            foreach ([[2, 61, "watches/fitbit"], [3, 62, "watches/apple-watch"]] as [$minutes, $value, $tag]) {
                foreach ($documentIds as $documentId) {
                    $timeSeries = $bulkInsert->timeSeriesFor($documentId, "Heartrate");
                    $timeSeries->append(DateUtils::addMinutes($baseLine, $minutes), [$value], $tag);
                    $timeSeries->close();
                }
            }
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                foreach ($documentIds as $documentId) {
                    $values = $session->timeSeriesFor($documentId, "Heartrate")->get();
                    $this->assertCount(3, $values);

                    $this->assertEquals([59], $values[0]->getValues());
                    $this->assertEquals("watches/fitbit", $values[0]->getTag());
                    $this->assertEquals(DateUtils::addMinutes($baseLine, 1), $values[0]->getTimestamp());

                    $this->assertEquals([61], $values[1]->getValues());
                    $this->assertEquals("watches/fitbit", $values[1]->getTag());
                    $this->assertEquals(DateUtils::addMinutes($baseLine, 2), $values[1]->getTimestamp());

                    $this->assertEquals([62], $values[2]->getValues());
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
    public function testCanAppendALotOfTimeSeries(int $numberOfTimeSeries): void
    {
        $store = $this->getDocumentStore("ts_b_a_lot");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());
            $documentId = "users/ayende";

            $bulkInsert = $store->bulkInsert();
            $bulkInsert->store(new User(), $documentId);
            $timeSeries = $bulkInsert->timeSeriesFor($documentId, "Heartrate");
            for ($i = 0; $i < $numberOfTimeSeries; $i++) {
                $timeSeries->append(DateUtils::addMinutes($baseLine, $i), [$i + 1], "watches/fitbit");
            }
            $timeSeries->close();
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $values = $session->timeSeriesFor($documentId, "Heartrate")->get();
                $this->assertCount($numberOfTimeSeries, $values);
                for ($i = 0; $i < $numberOfTimeSeries; $i++) {
                    $this->assertEquals(DateUtils::addMinutes($baseLine, $i), $values[$i]->getTimestamp());
                    $this->assertEquals($i + 1, $values[$i]->getValues()[0]);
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

    private static function etagOf(string $changeVector): int
    {
        preg_match('/A:(\d+)-/', $changeVector, $matches);
        return (int)$matches[1];
    }
}
