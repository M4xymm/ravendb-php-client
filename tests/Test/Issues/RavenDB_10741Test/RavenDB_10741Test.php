<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10741Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_10741Test extends RemoteTestBase
{
    public function testLazyLoadingWithDuplicateIdsWhenAlreadyInSessionShouldSucceed(): void
    {
        $store = $this->getDocumentStore("t15_10741");
        try {
            $doc = new Document();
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
                $loaded = $session->load(Document::class, [$doc->id, $doc->id]);
                $this->assertCount(1, $loaded);
                $this->assertArrayHasKey($doc->id, $loaded);

                $loaded = $session->advanced()->lazily()->load(Document::class, [$doc->id, $doc->id])->getValue();
                $this->assertCount(1, $loaded);
                $this->assertArrayHasKey($doc->id, $loaded);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
