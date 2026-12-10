<?php

namespace tests\RavenDB\Test\MailingList\_AlgirdasTest;

use DateTimeImmutable;
use DateTimeZone;
use tests\RavenDB\RemoteTestBase;

class AlgirdasTest extends RemoteTestBase
{
    public function testCheckForCorrectDateCompareBetweenLocalAndUtc(): void
    {
        $store = $this->getDocumentStore();
        try {
            $localDate = new DateTimeImmutable("now", new DateTimeZone("Europe/Warsaw"));

            $obj = new ObjectWithDate();
            $obj->setLocalDate($localDate);
            $obj->setUtcDate($localDate->setTimezone(new DateTimeZone("UTC")));

            $session = $store->openSession();
            try {
                $session->store($obj);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $readSession = $store->openSession();
            try {
                $equal = $readSession->query(ObjectWithDate::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("localDate", $obj->getUtcDate())
                    ->firstOrDefault();

                $this->assertNotNull($equal);
            } finally {
                $readSession->close();
            }
        } finally {
            $store->close();
        }
    }
}
