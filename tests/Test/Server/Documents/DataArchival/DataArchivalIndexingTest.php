<?php

namespace tests\RavenDB\Test\Server\Documents\DataArchival;

use RavenDB\Documents\DataArchival\ArchivedDataProcessingBehavior;
use RavenDB\Documents\Operations\Indexes\GetIndexStatisticsOperation;
use tests\RavenDB\RemoteTestBase;

class DataArchivalIndexingTest extends RemoteTestBase
{
    public function testCanGetArchivedDataProcessingBehaviorFromIndexStatistics(): void
    {
        $store = $this->getDocumentStore("t18_archival_index_stats");
        try {
            (new ArchivedCompanies_AddressText())->execute($store);

            $stats = $store->maintenance()->send(new GetIndexStatisticsOperation("ArchivedCompanies/AddressText"));

            $this->assertEquals(ArchivedDataProcessingBehavior::archivedOnly(), $stats->getArchivedDataProcessingBehavior());
        } finally {
            $store->close();
        }
    }
}
