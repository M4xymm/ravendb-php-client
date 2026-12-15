<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9684Test extends RemoteTestBase
{
    public function testShouldBeAbleToQueryTenantWithoutDefaultDatabaseSet(): void
    {
        $store = $this->getDocumentStore("t17b_9684");
        try {
            $database = $store->getDatabase() . "_tenant";

            $noDatabaseStore = new DocumentStore($store->getUrls());
            $noDatabaseStore->initialize();
            try {
                $this->assertNull($noDatabaseStore->getDatabase());

                $noDatabaseStore->maintenance()->server()->send(new CreateDatabaseOperation(new DatabaseRecord($database)));
                try {
                    $session = $noDatabaseStore->openSession($database);
                    try {
                        $this->assertEmpty($session->query(User::class)->waitForNonStaleResults()->toList());
                    } finally {
                        $session->close();
                    }
                } finally {
                    $noDatabaseStore->maintenance()->server()->send(new DeleteDatabasesOperation($database, true));
                }
            } finally {
                $noDatabaseStore->close();
            }
        } finally {
            $store->close();
        }
    }
}
