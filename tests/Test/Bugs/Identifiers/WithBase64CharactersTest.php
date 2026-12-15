<?php

namespace tests\RavenDB\Test\Bugs\Identifiers;

use stdClass;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class WithBase64CharactersTest extends RemoteTestBase
{
    public function testCanLoadEntity(): void
    {
        $specialId = 'SHA1-UdVhzPmv0o+wUez+Jirt0OFBcUY=';

        $store = $this->getDocumentStore('t19_base64_id');
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setId($specialId);
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->load(stdClass::class, $specialId));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
