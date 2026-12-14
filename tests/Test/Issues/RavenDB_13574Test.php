<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_13574Test extends RemoteTestBase
{
    public function testTimeSeriesNameShouldBeRemovedFromMetadata(): void
    {
        $store = $this->getDocumentStore("ts_d_13574_remove_name");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $session = $store->openSession();
            try {
                $session->store(new User(), "users/ayende");
                $session->timeSeriesFor("users/ayende", "Heartrate")
                        ->append(DateUtils::addMinutes($baseLine, 1), [58], "fitbit");
                $session->timeSeriesFor("users/ayende", "Heartrate2")
                        ->append(DateUtils::addMinutes($baseLine, 1), [58], "apple");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/ayende");
                $flags = $session->advanced()->getMetadataFor($user)->get(DocumentsMetadata::FLAGS);
                $this->assertStringContainsString("HasTimeSeries", $flags);

                $this->assertEquals(["Heartrate", "Heartrate2"], $session->advanced()->getTimeSeriesFor($user));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->timeSeriesFor("users/ayende", "Heartrate2")->delete();
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/ayende");
                $flags = $session->advanced()->getMetadataFor($user)->get(DocumentsMetadata::FLAGS);
                $this->assertStringContainsString("HasTimeSeries", $flags);

                $this->assertEquals(["Heartrate"], $session->advanced()->getTimeSeriesFor($user));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
