<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\SearchEngineType;
use RavenDB\Documents\Indexes\TimeSeries\AbstractJavaScriptTimeSeriesIndexCreationTask;

class MyTsIndex extends AbstractJavaScriptTimeSeriesIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->setMaps([
            "timeSeries.map('Companies', 'HeartRate', function (ts) {\n" .
            "return ts.Entries.map(entry => ({\n" .
            "        HeartBeat: entry.Values[0],\n" .
            "        Date: new Date(entry.Timestamp.getFullYear(), entry.Timestamp.getMonth(), entry.Timestamp.getDate()),\n" .
            "        User: ts.DocumentId\n" .
            "    }));\n" .
            "})"
        ]);

        $this->searchEngineType = SearchEngineType::corax();
    }
}
