<?php

namespace tests\RavenDB\Test\Bugs;

use stdClass;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class DeletingDynamicsTest extends RemoteTestBase
{
    public function testCanDeleteItemsUsingDynamic(): void
    {
        $store = $this->getDocumentStore('t19_deleting_dynamics');
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), 'users/1');
                $session->store(new User(), 'users/2');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->delete($session->load(stdClass::class, 'users/1'));
                $session->delete($session->load(stdClass::class, 'users/2'));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNull($session->load(stdClass::class, 'users/1'));
                $this->assertNull($session->load(stdClass::class, 'users/2'));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
