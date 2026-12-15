<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_21859Test extends RemoteTestBase
{
    public function testLoadAndLazyLoadShouldReturnNullWhenIdIsNull(): void
    {
        $store = $this->getDocumentStore("t16_21859");
        try {
            $session = $store->openSession();
            try {
                $this->assertNull($session->load(User::class, null));
                $this->assertNull($session->advanced()->lazily()->load(User::class, null)->getValue());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
