<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4300Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_4300Test extends RemoteTestBase
{
    private const SEARCH_TEXT = "Thing One \\";

    public function testEscapingBeforehandWorks(): void
    {
        $store = $this->getDocumentStore("t18_4300");
        try {
            (new ExampleIndex())->execute($store);

            $session = $store->openSession();
            try {
                $session->store(Example::create(self::SEARCH_TEXT));
                $session->store(Example::create("Thing Two"));
                $session->store(Example::create("Thing Three"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $results = $session->advanced()->documentQuery(Example::class, ExampleIndex::class)
                    ->waitForNonStaleResults()
                    ->search("name", self::SEARCH_TEXT)
                    ->toList();

                $this->assertNotEmpty($results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
