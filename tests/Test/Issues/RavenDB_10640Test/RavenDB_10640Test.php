<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10640Test;

use RavenDB\Constants\DocumentsIndexingFields;
use RavenDB\Documents\Session\QueryStatistics;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10640Test extends RemoteTestBase
{
    public function testLazyQueryCaching(): void
    {
        $store = $this->getDocumentStore("t17b_10640");
        try {
            (new DocsIndex())->execute($store);

            $session = $store->openSession();
            try {
                $stats = new QueryStatistics();
                $session->query(Doc::class, DocsIndex::class)->statistics($stats)->toList();
                $this->assertNotEquals(-1, $stats->getDurationInMs());

                $stats = new QueryStatistics();
                $session->query(Doc::class, DocsIndex::class)->statistics($stats)->toList();
                $this->assertEquals(-1, $stats->getDurationInMs());

                $stats = new QueryStatistics();
                $session->query(Doc::class, DocsIndex::class)
                    ->statistics($stats)
                    ->whereEquals(DocumentsIndexingFields::DOCUMENT_ID_FIELD_NAME, "doc-1")
                    ->lazily()
                    ->getValue();
                $this->assertNotEquals(-1, $stats->getDurationInMs());

                $stats = new QueryStatistics();
                $session->query(Doc::class, DocsIndex::class)
                    ->statistics($stats)
                    ->whereEquals(DocumentsIndexingFields::DOCUMENT_ID_FIELD_NAME, "doc-1")
                    ->lazily()
                    ->getValue();
                $this->assertEquals(-1, $stats->getDurationInMs());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
