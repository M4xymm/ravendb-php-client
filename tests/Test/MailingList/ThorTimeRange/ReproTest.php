<?php

namespace tests\RavenDB\Test\MailingList\ThorTimeRange;

use DateTime;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\RemoteTestBase;

class ReproTest extends RemoteTestBase
{
    public function testCanPersistAndLoadWorks2(): void
    {
        $store = $this->getDocumentStore('t19_thor_time_range');
        try {
            $this->storePeriods($store);

            $session = $store->openSession();
            try {
                $this->storePeriodsInSession($session);
                $session->saveChanges();

                $this->assertEquals('State 1', $session->load(Period2::class, 'Period2s/1')->getState());
                $this->assertEquals('State 2', $session->load(Period2::class, 'Period2s/2')->getState());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storePeriods(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $this->storePeriodsInSession($session);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function storePeriodsInSession(DocumentSessionInterface $session): void
    {
        $start = new DateTime('2012-11-11T23:00:00');
        $end = new DateTime('2012-11-11T23:59:59');
        $session->store(new Period2('Period2s/1', $start, $end, 'State 1'));
        $session->store(new Period2('Period2s/2', $start, $end, 'State 2'));
    }
}
