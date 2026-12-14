<?php

namespace tests\RavenDB\Test\Client\Queries;

use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Client\Queries\_RangeQueryTest\AccommodationsIndex;
use tests\RavenDB\Test\Client\Queries\_RangeQueryTest\TestAccommodation;

class RangeQueryTest extends RemoteTestBase
{
    public function testRangeQuery(): void
    {
        $store = $this->getDocumentStore('RangeQueryTest_' . bin2hex(random_bytes(4)));
        try {
            (new AccommodationsIndex())->execute($store);

            $session = $store->openSession();
            try {
                $accommodation = new TestAccommodation();
                $accommodation->id = "accommodation-1";
                $accommodation->existsInLanguage = true;
                $accommodation->imageUrl = "http://google.com/favicon.ico";
                $accommodation->categories = "Category";
                $session->store($accommodation);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $accommodations = $session->advanced()->documentQuery(null, AccommodationsIndex::class)
                    ->whereExists("imageUrl")
                    ->andAlso()
                    ->whereExists("categories")
                    ->andAlso()
                    ->whereEquals("existsInLanguage", true)
                    ->toList();

                $this->assertCount(1, $accommodations);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
