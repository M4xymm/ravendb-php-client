<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10118Test extends RemoteTestBase
{
    public function testShouldNotThrowAllTopologiesDownException(): void
    {
        $store = $this->getDocumentStore("closed_10118");
        try {
            $session = $store->openSession();
            $session->close();

            $this->expectException(IllegalStateException::class);
            $session->query(User::class)->toList();
        } finally {
            $store->close();
        }
    }

    public function testSaveChangesAfterSessionCloseThrows(): void
    {
        $store = $this->getDocumentStore("closed_10118_save");
        try {
            $session = $store->openSession();
            $session->store(new User());
            $session->close();

            $this->expectException(IllegalStateException::class);
            $session->saveChanges();
        } finally {
            $store->close();
        }
    }
}
