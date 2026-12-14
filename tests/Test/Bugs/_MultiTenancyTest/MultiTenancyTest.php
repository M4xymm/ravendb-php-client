<?php

namespace tests\RavenDB\Test\Bugs\_MultiTenancyTest;

use Closure;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class MultiTenancyTest extends RemoteTestBase
{
    public function testCanCreateDatabaseUsingExtensionMethod(): void
    {
        $this->assertTenantIsIsolatedFromDefaultDatabase();
    }

    public function testCanUseMultipleDatabases(): void
    {
        $this->assertTenantIsIsolatedFromDefaultDatabase();
    }

    public function testCanQueryTenantDatabase(): void
    {
        $this->withTenant(function (DocumentStoreInterface $store, string $tenant) {
            $this->storeUser($store, $tenant, "Hello");

            $session = $store->openSession($tenant);
            try {
                $this->assertNotEmpty($this->queryUsersNamedHello($session));
            } finally {
                $session->close();
            }
        });
    }

    public function testCanQueryDefaultDatabase(): void
    {
        $this->withTenant(function (DocumentStoreInterface $store, string $tenant) {
            $this->storeUser($store, $tenant, "Hello");

            $session = $store->openSession();
            try {
                $this->assertEmpty($this->queryUsersNamedHello($session));
            } finally {
                $session->close();
            }
        });
    }

    public function testOpenSessionUsesSpecifiedDefaultDatabase(): void
    {
        $this->withTenant(function (DocumentStoreInterface $store, string $tenant) {
            $tenantStore = new DocumentStore();
            $tenantStore->setUrls($store->getUrls());
            $tenantStore->setDatabase($tenant);
            $tenantStore->initialize();
            try {
                $this->assertEquals($tenant, $tenantStore->getDatabase());

                $userId = $this->storeUser($tenantStore, $tenant, "First Multitenant Bank");

                $session = $tenantStore->openSession();
                try {
                    $this->assertNotNull($session->load(User::class, $userId));
                } finally {
                    $session->close();
                }
            } finally {
                $tenantStore->close();
            }
        });
    }

    private function assertTenantIsIsolatedFromDefaultDatabase(): void
    {
        $this->withTenant(function (DocumentStoreInterface $store, string $tenant) {
            $userId = $this->storeUser($store, $tenant, "First Multitenant Bank");

            $session = $store->openSession();
            try {
                $this->assertNull($session->load(User::class, $userId));
            } finally {
                $session->close();
            }

            $session = $store->openSession($tenant);
            try {
                $this->assertNotNull($session->load(User::class, $userId));
            } finally {
                $session->close();
            }
        });
    }

    private function withTenant(Closure $action): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $tenant = $store->getDatabase() . "_northwind";
            $store->maintenance()->server()->send(new CreateDatabaseOperation(new DatabaseRecord($tenant)));
            try {
                $action($store, $tenant);
            } finally {
                $store->maintenance()->server()->send(new DeleteDatabasesOperation($tenant, true));
            }
        } finally {
            $store->close();
        }
    }

    private function queryUsersNamedHello(DocumentSessionInterface $session): array
    {
        return $session->query(User::class)->waitForNonStaleResults()->whereEquals("name", "Hello")->toList();
    }

    private function storeUser(DocumentStoreInterface $store, string $database, string $name): string
    {
        $session = $store->openSession($database);
        try {
            $user = new User();
            $user->setName($name);
            $session->store($user);
            $session->saveChanges();
            return $user->getId();
        } finally {
            $session->close();
        }
    }
}
