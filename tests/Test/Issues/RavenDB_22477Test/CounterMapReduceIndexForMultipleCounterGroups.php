<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\Counters\AbstractMultiMapCountersIndexCreationTask;
use RavenDB\Documents\Indexes\SearchEngineType;

class CounterMapReduceIndexForMultipleCounterGroups extends AbstractMultiMapCountersIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        for ($i = 0; $i < 100; $i++) {
            $this->addMap("from counter in counters.Users.Counter$i select new { Value = counter.Value, Count = 1 }");
        }

        $this->reduce = "from result in results " .
            "group result by new { result.Value } into g " .
            "select new { Value = g.Key.Value, Count = g.Sum(r => r.Count) }";

        $this->searchEngineType = SearchEngineType::corax();
    }
}
