<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\Counters\AbstractJavaScriptCountersIndexCreationTask;
use RavenDB\Documents\Indexes\SearchEngineType;

class MyCounterIndex extends AbstractJavaScriptCountersIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->setMaps(["counters.map('Companies', 'HeartRate', function (counter) {\n" .
            "return {\n" .
            "    HeartBeat: counter.Value,\n" .
            "    Name: counter.Name,\n" .
            "    User: counter.DocumentId\n" .
            "};\n" .
            "})"]);

        $this->searchEngineType = SearchEngineType::corax();
    }
}
