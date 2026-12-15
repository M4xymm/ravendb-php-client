<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10524Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_10524Test extends RemoteTestBase
{
    public function testLazyLoadReallyShouldNotLoadTheEntireDatabaseIfWeFindDocumentFromSession(): void
    {
        $store = $this->getDocumentStore("t15_10524");
        try {
            $doc = new Document();
            $doc->id = "myDocuments/123";
            $doc->name = "document";

            $session = $store->openSession();
            try {
                $session->store($doc);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->lazily()->load(Document::class, $doc->id);
                $session->load(Document::class, $doc->id);

                $before = $session->advanced()->getNumberOfRequests();
                $session->advanced()->eagerly()->executeAllPendingLazyOperations();
                $this->assertEquals($before, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
