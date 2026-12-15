<?php

namespace tests\RavenDB\Test\Bugs\_CreateIndexesRemotelyTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class TagsCount extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from post in docs.Posts from tag in post.tags select new { name = tag, count = 1, lastSeenAt = post.publishAt }";
        $this->reduce = "from tagCount in results group tagCount by tagCount.name into g select new { name = g.Key, count = g.Sum(x => x.count), lastSeenAt = g.Max(x => (DateTimeOffset)x.lastSeenAt) }";
    }
}
