<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3451Test extends RemoteTestBase
{
    public function testGetMetadataForStoredEntity(): void
    {
        $store = $this->getDocumentStore("t16_3451");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("John");
                $session->store($user);
                $session->saveChanges();

                $this->assertNotNull($session->advanced()->getMetadataFor($user));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
