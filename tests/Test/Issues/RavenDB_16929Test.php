<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16929Test extends RemoteTestBase
{
    public function testDocumentWithStringWithNullCharacterAtEndShouldNotHaveChangeOnLoad(): void
    {
        $store = $this->getDocumentStore("t16_16929");
        try {
            $session = $store->openSession();
            try {
                $doc = new User();
                $doc->setName("TestString\0");
                $session->store($doc, "doc/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $doc = $session->load(User::class, "doc/1");

                $this->assertEquals("TestString\0", $doc->getName());
                $this->assertFalse($session->advanced()->hasChanges());
                $this->assertFalse($session->advanced()->hasChanged($doc));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
