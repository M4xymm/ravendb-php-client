<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Documents\BulkInsert\BulkInsertOptions;
use RavenDB\Documents\Operations\GetStatisticsOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_17012Test extends RemoteTestBase
{
    public function testCanSkipOverwriteIfUnchangedWithTimeSeries(): void
    {
        $store = $this->getDocumentStore("t10_17012");
        try {
            $docId = uniqid("users/");
            $timeSeriesName = uniqid("ts-");

            $bulkInsert = $store->bulkInsert();
            $user = new User();
            $user->setName($docId);
            $bulkInsert->store($user, $docId);
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $session->timeSeriesFor($docId, $timeSeriesName)->append(new DateTime(), 1);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $lastDocEtag = $store->maintenance()->send(new GetStatisticsOperation())->getLastDocEtag();

            $options = new BulkInsertOptions();
            $options->setSkipOverwriteIfUnchanged(true);
            $bulkInsert = $store->bulkInsert(null, $options);
            $user = new User();
            $user->setName($docId);
            $bulkInsert->store($user, $docId);
            $bulkInsert->close();

            $this->assertEquals($lastDocEtag, $store->maintenance()->send(new GetStatisticsOperation())->getLastDocEtag());

            $session = $store->openSession();
            try {
                $this->assertCount(1, $session->timeSeriesFor($docId, $timeSeriesName)->get());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
