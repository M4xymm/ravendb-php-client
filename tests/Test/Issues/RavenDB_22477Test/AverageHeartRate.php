<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\Counters\AbstractCountersIndexCreationTask;
use RavenDB\Documents\Indexes\SearchEngineType;

class AverageHeartRate extends AbstractCountersIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from counter in counters.Users.HeartRate " .
            "select new { HeartBeat = counter.Value, Count = 1, Name = counter.Name }";

        $this->reduce = "from r in results " .
            "group r by r.Name into g " .
            "let sumHeartBeat = g.Sum(x => x.HeartBeat) " .
            "let sumCount = g.Sum(x => x.Count) " .
            "select new { HeartBeat = sumHeartBeat / sumCount, Name = g.Key, Count = sumCount }";

        $this->searchEngineType = SearchEngineType::corax();
    }
}
