<?php

namespace tests\RavenDB\Test\Issues\RavenDb827Test;

use tests\RavenDB\RemoteTestBase;

class RavenDb827Test extends RemoteTestBase
{
    public function testCanUseDictionaryCreatedFieldInLuceneSearch(): void
    {
        $store = $this->getDocumentStore("t18_827");
        try {
            $store->executeIndex(new TranDocumentIndex());

            $session = $store->openSession();
            try {
                $tranTest = new TranDocument();
                $tranTest->trans = ["en" => "abc", "fi" => "def"];
                $session->store($tranTest);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->advanced()->documentQuery(TranDocument::class, TranDocumentIndex::class)
                    ->waitForNonStaleResults()
                    ->search("trans_en", "abc")
                    ->toList();

                $this->assertCount(1, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
