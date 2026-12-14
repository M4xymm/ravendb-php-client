<?php

namespace tests\RavenDB\Test\Client\Queries\_RangeQueryTest;

use RavenDB\Documents\Indexes\AbstractMultiMapIndexCreationTask;

class AccommodationsIndex extends AbstractMultiMapIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->addMap(
            "from acc in docs.TestAccommodations select new { " .
            "id = acc.id, bestPrice = acc.bestPrice, priceFrom = acc.priceFrom, " .
            "productReference = acc.productReference, imageUrl = acc.imageUrl, " .
            "existsInLanguage = acc.existsInLanguage, categories = acc.categories }"
        );
    }
}
