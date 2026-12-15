<?php

namespace tests\RavenDB\Test\Issues\_RavenDB1009Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB1009Test extends RemoteTestBase
{
    public function testCanHandleWhenSettingByteArrayToNull(): void
    {
        $store = $this->getDocumentStore('t19_byte_array_from_null');
        try {
            $session = $store->openSession();
            try {
                $session->store(new Foo(), 'foos/1');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $foo = $session->load(Foo::class, 'foos/1');
                $foo->setHash(array_fill(0, 100, 0));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertCount(100, $session->load(Foo::class, 'foos/1')->getHash());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
