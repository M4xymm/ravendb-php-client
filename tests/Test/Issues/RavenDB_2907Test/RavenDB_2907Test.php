<?php

namespace tests\RavenDB\Test\Issues\RavenDB_2907Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_2907Test extends RemoteTestBase
{
    public function testCanIncludeDictionaryKey(): void
    {
        $store = $this->getDocumentStore("t15_2907");
        try {
            [$fooId, $barId] = self::makeAndStoreEntities($store);

            $session = $store->openSession();
            try {
                $loaded = $session->include("barIdInKey.\$Keys")->load(Foo::class, $fooId);
                $this->assertNotNull($loaded);
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());

                $this->assertNotNull($session->load(Bar::class, $barId));
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanIncludeDictionaryValue(): void
    {
        $store = $this->getDocumentStore("t15_2907");
        try {
            [$fooId, $barId] = self::makeAndStoreEntities($store);

            $session = $store->openSession();
            try {
                $loaded = $session->include("barIdInValue.\$Values")->load(Foo::class, $fooId);
                $this->assertNotNull($loaded);
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());

                $this->assertNotNull($session->load(Bar::class, $barId));
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function makeAndStoreEntities(DocumentStoreInterface $store): array
    {
        $session = $store->openSession();
        try {
            $bar = new Bar();
            $session->store($bar);

            $foo = new Foo();
            $foo->barIdInKey = [$bar->id => "Some Value"];
            $foo->barIdInValue = ["Some Key" => $bar->id];
            $session->store($foo);

            $session->saveChanges();

            return [$foo->id, $bar->id];
        } finally {
            $session->close();
        }
    }
}
