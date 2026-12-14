<?php

namespace tests\RavenDB\Test\Issues\RavenDB_21713Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_21713Test extends RemoteTestBase
{
    public function testShouldNotThrowWhenReadingNewValueOfChangedArray(): void
    {
        $store = $this->getDocumentStore("t16_21713");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Item(), "items/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = $session->load(Item::class, "items/1");
                $item->setList(["1", "2"]);

                $changes = $session->advanced()->whatChangedFor($item);

                $this->assertCount(1, $changes);
                $this->assertEquals(["1", "2"], $changes[0]->getFieldNewValue());

                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
