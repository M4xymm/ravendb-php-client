<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3393Test extends RemoteTestBase
{
    public function testGetStatisticsForDatabaseCommand(): void
    {
        $store = $this->getDocumentStore("t16_3393");
        try {
            $dbName = "t16_3393_other_" . uniqid();
            $record = new DatabaseRecord();
            $record->setDatabaseName($dbName);
            $store->maintenance()->server()->send(new CreateDatabaseOperation($record));
            try {
                $session = $store->openSession($dbName);
                try {
                    foreach (["Toyota", "Toyota", "Mazda", "Mazda"] as $name) {
                        $user = new User();
                        $user->setName($name);
                        $session->store($user);
                    }
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $sysStats = $store->maintenance()->send(new GetStatisticsOperation());
                $dbStats = $store->maintenance()->forDatabase($dbName)->send(new GetStatisticsOperation());
                $dbStats2 = $store->maintenance()->forDatabase($dbName)->forDatabase($dbName)->send(new GetStatisticsOperation());

                $this->assertEquals($dbStats->getDatabaseId(), $dbStats2->getDatabaseId());
                $this->assertNotEquals($dbStats2->getDatabaseId(), $sysStats->getDatabaseId());
                $this->assertNotEquals($dbStats->getDatabaseId(), $sysStats->getDatabaseId());
            } finally {
                $store->maintenance()->server()->send(new DeleteDatabasesOperation($dbName, true));
            }
        } finally {
            $store->close();
        }
    }
}
