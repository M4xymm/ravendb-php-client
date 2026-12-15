<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19385Test;

use RavenDB\Exceptions\RavenException;
use RavenDB\Type\Duration;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19385Test extends RemoteTestBase
{
    private const QUERY = "declare function output(row) { for (var i = 0; i < 5000; i++) {} return(row); } from index 'DocIndex' as row select output(row)";

    public function testTimeoutInLazyQueries(): void
    {
        $store = $this->getDocumentStore("t18_19385");
        try {
            (new DocIndex())->execute($store);

            $bulkInsert = $store->bulkInsert();
            try {
                for ($i = 1; $i <= 1000; $i++) {
                    $doc = new Doc();
                    $doc->id = "doc-" . $i;
                    $bulkInsert->store($doc);
                }
            } finally {
                $bulkInsert->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $timeout = $store->setRequestTimeout(Duration::ofMillis(50));
                try {
                    $this->assertThrowsRavenException(fn() => $session->advanced()->rawQuery(Doc::class, self::QUERY)->toList());

                    $lazyQuery = $session->advanced()->rawQuery(Doc::class, self::QUERY)->lazily();
                    $this->assertThrowsRavenException(fn() => $lazyQuery->getValue());
                } finally {
                    $timeout->close();
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function assertThrowsRavenException(\Closure $action): void
    {
        try {
            $action();
        } catch (RavenException $exception) {
            $this->addToAssertionCount(1);
            return;
        }
        $this->fail("Expected RavenException");
    }
}
