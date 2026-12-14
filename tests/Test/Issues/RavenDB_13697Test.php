<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Exceptions\Database\DatabaseDoesNotExistException;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use RavenDB\ServerWide\GetDatabaseRecordOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_13697Test extends RemoteTestBase
{
    public function testCanGetValueAfterDbFirstCreationWithPreviousError(): void
    {
        $store = $this->getDocumentStore("t16_13697");
        $documentStore = new DocumentStore($store->getUrls(), $store->getDatabase() . "-" . uniqid());
        try {
            $documentStore->initialize();

            $changes = $documentStore->changes();
            $changes->forDocumentsInCollection(User::class);
            try {
                $changes->ensureConnectedNow();
                $this->fail("Expected DatabaseDoesNotExistException");
            } catch (DatabaseDoesNotExistException) {
            }

            $this->assertNull($documentStore->maintenance()->server()->send(new GetDatabaseRecordOperation($documentStore->getDatabase())));

            $record = new DatabaseRecord();
            $record->setDatabaseName($documentStore->getDatabase());
            $documentStore->maintenance()->server()->send(new CreateDatabaseOperation($record));
            try {
                $session = $documentStore->openSession();
                try {
                    $this->assertNull($session->load(User::class, "TheVersion"));
                } finally {
                    $session->close();
                }
            } finally {
                $documentStore->maintenance()->server()->send(new DeleteDatabasesOperation($documentStore->getDatabase(), true));
            }
        } finally {
            $documentStore->close();
            $store->close();
        }
    }
}
