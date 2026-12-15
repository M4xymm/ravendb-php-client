<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16963Test;

use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16963Test extends RemoteTestBase
{
    private const RQL_KEYWORDS = ["as", "select", "where", "load", "group", "order", "include", "filter"];

    public function testCanUseKeywordsInInclude(): void
    {
        $store = $this->getDocumentStore("t17b_16963");
        try {
            $document = ["@metadata" => ["@collection" => "Users"]];

            $session = $store->openSession();
            try {
                foreach (self::RQL_KEYWORDS as $keyword) {
                    $referenced = new Referenced();
                    $referenced->name = $keyword;
                    $session->store($referenced, $keyword);
                    $document[$keyword] = $referenced->id;
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $store->getRequestExecutor()->execute(new PutDocumentCommand("users/1", null, $document));

            $session = $store->openSession();
            try {
                $query = $session->query(User::class)->waitForNonStaleResults();
                foreach (self::RQL_KEYWORDS as $keyword) {
                    $query = $query->include($keyword);
                }

                $expected = "from 'Users' include " . implode(",", array_map(fn($k) => "'" . $k . "'", self::RQL_KEYWORDS));
                $this->assertEquals($expected, $query->toString());

                $this->assertCount(1, $query->toList());

                foreach (self::RQL_KEYWORDS as $keyword) {
                    $doc = $session->load(Referenced::class, $keyword);
                    $this->assertNotNull($doc);
                    $this->assertEquals($doc->id, $doc->name);
                }

                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
