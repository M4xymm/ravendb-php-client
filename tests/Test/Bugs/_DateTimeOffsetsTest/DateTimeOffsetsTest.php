<?php

namespace tests\RavenDB\Test\Bugs\_DateTimeOffsetsTest;

use DateTimeImmutable;
use tests\RavenDB\RemoteTestBase;

class DateTimeOffsetsTest extends RemoteTestBase
{
    public function testCanSaveAndLoad(): void
    {
        $dateTimeOffset = new DateTimeImmutable('2024-05-06T07:08:09.123+05:30');

        $store = $this->getDocumentStore('t19_datetime_offsets');
        try {
            $session = $store->openSession();
            try {
                $withDate = new EntityWithNullableDateTimeOffset();
                $withDate->setAt($dateTimeOffset);
                $session->store($withDate);

                $withoutDate = new EntityWithNullableDateTimeOffset();
                $session->store($withoutDate);

                $session->saveChanges();
                $withDateId = $withDate->getId();
                $withoutDateId = $withoutDate->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $at = $session->load(EntityWithNullableDateTimeOffset::class, $withDateId)->getAt();
                $this->assertEquals($dateTimeOffset, $at);
                $this->assertEquals('+05:30', $at->format('P'));
                $this->assertNull($session->load(EntityWithNullableDateTimeOffset::class, $withoutDateId)->getAt());
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
