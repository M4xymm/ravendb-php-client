<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Operations\GetStatisticsOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11902Test extends RemoteTestBase
{
    public function testCanInsertDocWithSingleQuotationCharInId(): void
    {
        $ids = ["GeoData/D'horn/113736", "GeoData/D\"horn/113736", "GeoData/D\\\"horn/113736"];

        $store = $this->getDocumentStore("t16_11902");
        try {
            foreach ($ids as $id) {
                $session = $store->openSession();
                try {
                    $user = new User();
                    $user->setId($id);
                    $session->store($user);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }
            }

            foreach ($ids as $id) {
                $bulkInsert = $store->bulkInsert();
                try {
                    $user = new User();
                    $user->setId($id);
                    $bulkInsert->store($user);
                } finally {
                    $bulkInsert->close();
                }
            }

            $stats = $store->maintenance()->send(new GetStatisticsOperation());
            $this->assertEquals(3, $stats->getCountOfDocuments());
        } finally {
            $store->close();
        }
    }
}
