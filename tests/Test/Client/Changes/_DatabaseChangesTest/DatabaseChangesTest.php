<?php

namespace tests\RavenDB\Test\Client\Changes\_DatabaseChangesTest;

use RavenDB\Documents\Changes\OnReconnect;
use RavenDB\Exceptions\Database\DatabaseDoesNotExistException;
use RavenDB\Exceptions\IllegalStateException;
use RavenDB\Primitives\EventArgs;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use RavenDB\Type\Duration;
use RavenDB\Documents\Changes\DocumentChange;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class DatabaseChangesTest extends RemoteTestBase
{
    public function testDatabaseChangesWhenRetryAfterCreatingDatabaseShouldSubscribe(): void
    {
        $store = $this->getDocumentStore();
        try {
            $database = $store->getDatabase() . "_created_later";

            $changes = $store->changes($database);
            $observable = $changes->forDocumentsInCollection(User::class);
            try {
                $observable->ensureSubscribedNow();
                $this->fail("Expected DatabaseDoesNotExistException");
            } catch (DatabaseDoesNotExistException) {
                $this->assertFalse($changes->isConnected());
            }
            $changes->close();

            $store->maintenance()->server()->send(new CreateDatabaseOperation(new DatabaseRecord($database)));
            try {
                $changes = $store->changes($database);
                $observable = $changes->forDocumentsInCollection(User::class);
                $observable->ensureSubscribedNow();

                $this->assertTrue($changes->isConnected());
                $changes->close();
            } finally {
                $store->maintenance()->server()->send(new DeleteDatabasesOperation($database, true));
            }
        } finally {
            $store->close();
        }
    }

    public function testDatabaseChangesWhenTryToReconnectAfterDeletingDatabaseShouldFailToSubscribe(): void
    {
        $store = $this->getDocumentStore();
        try {
            $database = $store->getDatabase() . "_deleted";
            $store->maintenance()->server()->send(new CreateDatabaseOperation(new DatabaseRecord($database)));

            $statuses = [];
            $changes = $store->changes($database);
            $changes->addConnectionStatusChangedListener(function ($sender, EventArgs $args) use (&$statuses) {
                $statuses[] = $args;
            });
            $observable = $changes->forDocumentsInCollection(User::class);
            $observable->ensureSubscribedNow();
            $this->assertInstanceOf(OnReconnect::class, $statuses[0]);

            $store->maintenance()->server()->send(new DeleteDatabasesOperation($database, true));

            try {
                $changes->processChanges(Duration::ofSeconds(30));
                $this->fail("Expected DatabaseDoesNotExistException");
            } catch (DatabaseDoesNotExistException) {
                $this->assertFalse($changes->isConnected());
                $this->assertNotInstanceOf(OnReconnect::class, end($statuses));
            }
            $changes->close();

            $changes = $store->changes($database);
            $this->expectException(DatabaseDoesNotExistException::class);
            $changes->forDocumentsInCollection(User::class)->ensureSubscribedNow();
        } finally {
            $store->close();
        }
    }

    public function testDatabaseChangesWhenDisposeDatabaseChangesShouldSetConnectionStateDisposed(): void
    {
        $store = $this->getDocumentStore();
        try {
            $changes = $store->changes();
            $observable = $changes->forDocumentsInCollection(User::class);
            $observable->ensureSubscribedNow();

            $changes->close();

            $this->assertNotSame($changes, $store->changes());

            $this->expectException(IllegalStateException::class);
            $observable->ensureSubscribedNow();
        } finally {
            $store->close();
        }
    }

    public function testClosingFromCallbackStopsProcessingChanges(): void
    {
        $store = $this->getDocumentStore();
        try {
            $changes = $store->changes();
            $observable = $changes->forAllDocuments();
            $observable->subscribe(function () use ($changes) {
                $changes->close();
            });
            $observable->ensureSubscribedNow();

            $session = $store->openSession();
            try {
                $session->store(new User(), "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $start = hrtime(true);
            $this->assertFalse($changes->processChanges(Duration::ofSeconds(30)));
            $this->assertLessThan(15, (hrtime(true) - $start) / 1e9);
            $this->assertFalse($changes->isConnected());
        } finally {
            $store->close();
        }
    }

    public function testCanConnectToRequestedNode(): void
    {
        $store = $this->getDocumentStore();
        try {
            $requestExecutor = $store->getRequestExecutor();
            $requestExecutor->ensureFirstTopologyUpdate();
            $nodeTag = $requestExecutor->getTopologyNodes()[0]->getClusterTag();

            $changes = $store->changes(null, $nodeTag);
            $this->assertNotSame($changes, $store->changes());

            $ids = [];
            $observable = $changes->forDocument("users/1");
            $observable->subscribe(function (DocumentChange $change) use (&$ids) {
                $ids[] = $change->getId();
            });
            $observable->ensureSubscribedNow();

            $session = $store->openSession();
            try {
                $session->store(new User(), "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertTrue($changes->processChanges(Duration::ofSeconds(10), function () use (&$ids) {
                return count($ids) > 0;
            }));
            $this->assertEquals(["users/1"], $ids);
        } finally {
            $store->close();
        }
    }
}
