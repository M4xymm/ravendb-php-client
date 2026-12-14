<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Exceptions\ConcurrencyException;
use RavenDB\Exceptions\RavenException;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9576Test extends RemoteTestBase
{
    public function testIdentitiesShouldNotOverwriteExistingDocuments(): void
    {
        $store = $this->getDocumentStore("t16_9576");
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 5; $i++) {
                    $session->store(new User(), "users/" . $i);
                }
                $session->saveChanges();

                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users|");

                try {
                    $session->saveChanges();
                    $this->fail("Expected ConcurrencyException");
                } catch (ConcurrencyException $e) {
                    $this->assertStringContainsString("Document users/1 has change vector ", $e->getMessage());
                    $this->assertStringContainsString(", but Put was called with expecting new document. Optimistic concurrency violation, transaction will be aborted.", $e->getMessage());
                }

                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users|", "ExpectedChangeVector");

                try {
                    $session->saveChanges();
                    $this->fail("Expected RavenException");
                } catch (RavenException $e) {
                    $this->assertStringContainsString("System.InvalidOperationException: You cannot use change vector (ExpectedChangeVector) when using identity in the document ID (users/3).", $e->getMessage());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
