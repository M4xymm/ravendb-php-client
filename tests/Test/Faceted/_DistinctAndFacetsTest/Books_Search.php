<?php

namespace tests\RavenDB\Test\Faceted\_DistinctAndFacetsTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class Books_Search extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from book in docs.Books select new { book.category, book.author, " .
            "PrimaryTag = book.tags.Where(x => x.primary).Select(x => x.name), " .
            "SecondayTag = book.tags.Where(x => x.primary == false).Select(x => x.name) }";
        $this->store("author", FieldStorage::yes());
    }
}
