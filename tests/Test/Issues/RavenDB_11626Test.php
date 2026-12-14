<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11626Test extends RemoteTestBase
{
    public function testExistsShouldReturnFalseWhenSessionContainsDocumentAsDeleted(): void
    {
        $id = "docs/1";
        $store = $this->getDocumentStore("t16_11626");
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), $id);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $doc = $session->load(User::class, $id);
                $this->assertNotNull($doc);

                $session->delete($doc);
                $this->assertNull($session->load(User::class, $id));

                $this->assertFalse($session->advanced()->exists($id));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
