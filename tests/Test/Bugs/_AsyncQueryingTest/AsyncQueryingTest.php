<?php

namespace tests\RavenDB\Test\Bugs\_AsyncQueryingTest;

use tests\RavenDB\RemoteTestBase;

class AsyncQueryingTest extends RemoteTestBase
{
    public function testCanQueryUsingAsyncSession(): void
    {
        $store = $this->getDocumentStore("t17b_async_querying");
        try {
            $session = $store->openSession();
            try {
                $person = new Person();
                $person->name = "Ayende";
                $session->store($person);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $result = $session->advanced()->documentQuery(Person::class)
                    ->whereEquals("name", "Ayende")
                    ->waitForNonStaleResults()
                    ->toList();

                $this->assertEquals("Ayende", $result[0]->name);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
