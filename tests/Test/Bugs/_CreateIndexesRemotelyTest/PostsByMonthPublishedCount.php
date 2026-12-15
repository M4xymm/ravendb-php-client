<?php

namespace tests\RavenDB\Test\Bugs\_CreateIndexesRemotelyTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class PostsByMonthPublishedCount extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from post in docs.Posts select new { post.publishAt.Year, post.publishAt.Month, count = 1 }";
        $this->reduce = "from result in results group result by new { result.Year, result.Month } into g select new { g.Key.Year, g.Key.Month, count = g.Sum(x => x.count) }";
    }
}
