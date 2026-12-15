<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9158Test;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Exceptions\ConcurrencyException;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9158Test extends RemoteTestBase
{
    public function testRavenShouldThrowConcurrencyExceptionWhenUsingLoadedEntityAndSpecificChangeVector(): void
    {
        $store = $this->getDocumentStore("t15_9158");
        try {
            [$id, $changeVector] = $this->storeAndModifyUser($store);

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, $id);
                $user->username = "baz";

                $this->expectException(ConcurrencyException::class);
                $session->store($user, $id, $changeVector);
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testRavenShouldThrowConcurrencyExceptionWhenUsingLoadedEntityFromDifferentSessionAndSpecificChangeVector(): void
    {
        $store = $this->getDocumentStore("t15_9158");
        try {
            [$id, $changeVector] = $this->storeAndModifyUser($store);

            $otherSession = $store->openSession();
            try {
                $user = $otherSession->load(User::class, $id);
            } finally {
                $otherSession->close();
            }

            $session = $store->openSession();
            try {
                $user->username = "baz";

                $this->expectException(ConcurrencyException::class);
                $session->store($user, $id, $changeVector);
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storeAndModifyUser(DocumentStoreInterface $store): array
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->id = "Users/";
            $user->username = "foo";
            $session->store($user);
            $session->saveChanges();

            $id = $user->id;
            $changeVector = $session->advanced()->getChangeVectorFor($user);
        } finally {
            $session->close();
        }

        $session = $store->openSession();
        try {
            $user = new User();
            $user->id = $id;
            $user->username = "bar";
            $session->store($user);
            $session->saveChanges();

            $this->assertNotEquals($changeVector, $session->advanced()->getChangeVectorFor($user));
        } finally {
            $session->close();
        }

        return [$id, $changeVector];
    }
}
