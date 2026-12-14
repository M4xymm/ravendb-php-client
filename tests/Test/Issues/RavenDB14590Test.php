<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RavenTestHelper;
use tests\RavenDB\RemoteTestBase;

class RavenDB14590Test extends RemoteTestBase
{
    public function testCanGetUpdatesTimeSeriesValuesUsingInclude(): void
    {
        $store = $this->getDocumentStore("ts_c_14590_load");
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $baseline = RavenTestHelper::utcToday();

            for ($i = 0; $i < 3; $i++) {
                $session = $store->openSession();
                try {
                    $doc = $session->load(User::class, "users/1", function ($include) {
                        $include->includeTimeSeries("speed");
                    });

                    $this->assertSeriesFromCacheAndAppend($session, $doc, "speed", $i, $baseline);
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }

    public function testCanGetUpdatesTimeSeriesValuesUsingInclude_UsingQuery(): void
    {
        $store = $this->getDocumentStore("ts_c_14590_query");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("ayende");
                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $baseline = RavenTestHelper::utcToday();

            for ($i = 0; $i < 3; $i++) {
                $session = $store->openSession();
                try {
                    $docs = $session->query(User::class)
                        ->include(function ($include) {
                            $include->includeTimeSeries("speed");
                        })
                        ->toList();

                    $this->assertCount(1, $docs);
                    $this->assertSeriesFromCacheAndAppend($session, $docs[0], "speed", $i, $baseline);
                } finally {
                    $session->close();
                }
            }

            for ($i = 0; $i < 3; $i++) {
                $session = $store->openSession();
                try {
                    $docs = $session->query(User::class)
                        ->whereEquals("name", "ayende")
                        ->waitForNonStaleResults()
                        ->include(function ($include) {
                            $include->includeTimeSeries("speed2");
                        })
                        ->toList();

                    $this->assertCount(1, $docs);
                    $this->assertSeriesFromCacheAndAppend($session, $docs[0], "speed2", $i, $baseline);
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }

    private function assertSeriesFromCacheAndAppend(DocumentSessionInterface $session, User $doc, string $name, int $expectedCount, DateTime $baseline): void
    {
        $numOfRequests = $session->advanced()->getNumberOfRequests();

        $series = $session->timeSeriesFor($doc, $name)->get();

        $this->assertEquals($numOfRequests, $session->advanced()->getNumberOfRequests());
        $this->assertCount($expectedCount, $series);

        for ($j = 0; $j < $expectedCount; $j++) {
            $this->assertEquals($j, $series[$j]->getValue());
        }

        $session->timeSeriesFor($doc, $name)->append(DateUtils::addMinutes($baseline, $expectedCount), $expectedCount);
        $session->saveChanges();
    }
}
