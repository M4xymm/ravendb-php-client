<?php

namespace tests\RavenDB\Test\Issues\_RavenDB_14386Test;

use DateTime;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Exceptions\Documents\DocumentDoesNotExistException;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_14386Test extends RemoteTestBase
{
    private const ID = "users/1-A";
    private const ID2 = "users/2-A";
    private const TAG = "Heartrate";
    private const TAG2 = "Raven";

    public function testTimeSeriesCopy(): void
    {
        $store = $this->getDocumentStore("ts_d_14386_copy");
        try {
            $this->storeSourceTimeSeries($store, true);

            $session = $store->openSession();
            try {
                $user2 = $session->load(User::class, self::ID2);
                $user = $session->load(User::class, self::ID);

                $session->saveChanges();

                $this->assertNull($session->timeSeriesFor($user2, self::TAG)->get());
                $this->assertNull($session->timeSeriesFor($user2, self::TAG2)->get());

                foreach ($session->advanced()->getTimeSeriesFor($user) as $name) {
                    $session->advanced()->defer(new CopyTimeSeriesCommandData(self::ID, $name, self::ID2, $name));
                }

                $session->saveChanges();

                $this->assertCount(21, $session->timeSeriesFor($user2, self::TAG)->get());
                $this->assertCount(51, $session->timeSeriesFor($user2, self::TAG2)->get());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testTimeSeriesCopyFail(): void
    {
        $store = $this->getDocumentStore("ts_d_14386_copy_fail");
        try {
            $this->storeSourceTimeSeries($store, false);

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, self::ID);

                foreach ($session->advanced()->getTimeSeriesFor($user) as $name) {
                    $session->advanced()->defer(new CopyTimeSeriesCommandData(self::ID, $name, self::ID2, $name));
                }

                $this->expectException(DocumentDoesNotExistException::class);
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeSourceTimeSeries(DocumentStoreInterface $store, bool $storeDestination): void
    {
        $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

        $session = $store->openSession();
        try {
            $session->store(new User(), self::ID);

            $tsf = $session->timeSeriesFor(self::ID, self::TAG);
            for ($i = 0; $i <= 20; $i++) {
                $tsf->append(DateUtils::addMinutes($baseLine, $i), [$i], "watches/apple");
            }

            $tsf = $session->timeSeriesFor(self::ID, self::TAG2);
            for ($i = 0; $i <= 50; $i++) {
                $tsf->append(DateUtils::addMinutes($baseLine, $i), [$i], "watches/apple");
            }

            if ($storeDestination) {
                $session->store(new User(), self::ID2);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
