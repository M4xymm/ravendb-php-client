<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4983Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4983Test extends RemoteTestBase
{
    public function testShouldLoadUserWithIncludesFromSessionTwice(): void
    {
        $store = $this->getDocumentStore("t14_4983_includes");
        try {
            $userRoles = [new UserRole("Administrator"), new UserRole("Staff")];
            $user = new User();
            $user->name = "Filipp";
            $user->userRoles = array_map(fn(UserRole $role) => $role->id, $userRoles);

            $session = $store->openSession();
            try {
                $session->store($user);
                foreach ($userRoles as $userRole) {
                    $session->store($userRole);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $userFromDb = $session->include("userRoles")->load(User::class, $user->id);
                $this->assertNotNull($userFromDb);

                foreach ($user->userRoles as $key) {
                    $this->assertTrue($session->advanced()->isLoaded($key));
                }

                $requests = $session->advanced()->getNumberOfRequests();
                $userRolesFromDb = $session->load(UserRole::class, $userFromDb->userRoles);
                $this->assertEquals($requests, $session->advanced()->getNumberOfRequests());

                $this->assertCount(2, $userRolesFromDb);
                foreach ($userRoles as $userRole) {
                    $this->assertNotNull($userRolesFromDb[$userRole->id]);
                    $this->assertEquals($userRole->name, $userRolesFromDb[$userRole->id]->name);
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldLoadUserFromSessionTwice(): void
    {
        $store = $this->getDocumentStore("t14_4983_load");
        try {
            $user = $this->storeUser($store);

            $session = $store->openSession();
            try {
                $userA = $session->load(User::class, $user->id);
                $userB = $session->load(User::class, $user->id);

                $this->assertTrue($session->advanced()->isLoaded($user->id));
                $this->assertNotNull($userA);
                $this->assertEquals($user->name, $userA->name);
                $this->assertSame($userA, $userB);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldLazyLoadUserFromSessionTwice(): void
    {
        $store = $this->getDocumentStore("t14_4983_lazy");
        try {
            $user = $this->storeUser($store);

            $session = $store->openSession();
            try {
                $lazyUserA = $session->advanced()->lazily()->load(User::class, $user->id);
                $lazyUserB = $session->advanced()->lazily()->load(User::class, $user->id);

                $session->advanced()->eagerly()->executeAllPendingLazyOperations();

                $userA = $lazyUserA->getValue();
                $userB = $lazyUserB->getValue();

                $this->assertTrue($session->advanced()->isLoaded($user->id));
                $this->assertNotNull($userA);
                $this->assertEquals($user->name, $userA->name);
                $this->assertSame($userA, $userB);

                $this->assertNotNull($session->advanced()->lazily()->load(User::class, $user->id)->getValue());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testShouldMultiLoadUserFromSessionTwice(): void
    {
        $store = $this->getDocumentStore("t14_4983_multi_load");
        try {
            $user = $this->storeUser($store);

            $session = $store->openSession();
            try {
                $lazyUsersA = $session->advanced()->lazily()->load(User::class, [$user->id, $user->id]);
                $lazyUsersB = $session->advanced()->lazily()->load(User::class, [$user->id, $user->id, $user->id]);

                $session->advanced()->eagerly()->executeAllPendingLazyOperations();

                foreach ([$lazyUsersA->getValue(), $lazyUsersB->getValue()] as $users) {
                    $this->assertCount(1, $users);
                    foreach ($users as $loaded) {
                        $this->assertNotNull($loaded);
                        $this->assertEquals($user->id, $loaded->id);
                    }
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeUser(DocumentStoreInterface $store): User
    {
        $user = new User();
        $user->name = "Filipp";

        $session = $store->openSession();
        try {
            $session->store($user);
            $session->saveChanges();
        } finally {
            $session->close();
        }

        return $user;
    }
}
