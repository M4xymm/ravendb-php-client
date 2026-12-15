<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3302Test;

use DateInterval;
use DateTime;
use RavenDB\Documents\Session\DocumentQueryInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\RavenTestHelper;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3302Test extends RemoteTestBase
{
    public function testCanIndexAndQuery(): void
    {
        $now = new DateTime();
        $store = $this->getDocumentStore("t18_3302");
        try {
            (new TicketTimerIndex())->execute($store);

            $session = $store->openSession();
            try {
                foreach (["locations-1", "locations-2"] as $location) {
                    $session->store(self::ticket($location, clone $now));
                    $session->store(self::ticket($location, (clone $now)->sub(new DateInterval("P1Y"))));
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $query = $this->criticalTicketsQuery($session)
                    ->whereIn("locationId", ["locations-1"])
                    ->andAlso()
                    ->not()->whereEquals("criticalDate", null)
                    ->andAlso()
                    ->whereLessThan("criticalDate", $now)
                    ->selectFields(IndexEntry::class)
                    ->waitForNonStaleResults();
                $this->assertCount(1, $query->toList());

                $subclauseQuery = $this->criticalTicketsQuery($session)
                    ->openSubclause()
                    ->whereIn("locationId", ["locations-1"])
                    ->andAlso()
                    ->not()->whereEquals("criticalDate", null)
                    ->andAlso()
                    ->whereLessThan("criticalDate", $now)
                    ->closeSubclause()
                    ->selectFields(IndexEntry::class)
                    ->waitForNonStaleResults();
                $this->assertCount(1, $subclauseQuery->toList());

                RavenTestHelper::assertNoIndexErrors($store);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function criticalTicketsQuery(DocumentSessionInterface $session): DocumentQueryInterface
    {
        return $session->advanced()->documentQuery(IndexEntry::class, TicketTimerIndex::class);
    }

    private static function ticket(string $location, DateTime $dateUpdated): Ticket
    {
        $ticket = new Ticket();
        $ticket->setLocationId($location);
        $ticket->setDateUpdated($dateUpdated);
        return $ticket;
    }
}
