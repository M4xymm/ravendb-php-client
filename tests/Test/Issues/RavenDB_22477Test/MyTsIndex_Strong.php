<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\SearchEngineType;
use RavenDB\Documents\Indexes\TimeSeries\AbstractTimeSeriesIndexCreationTask;

class MyTsIndex_Strong extends AbstractTimeSeriesIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        $this->map = "from ts in timeSeries.Companies.HeartRate " .
            "from entry in ts.Entries " .
            "select new { " .
            "   HeartBeat = entry.Values[0], " .
            "   entry.Timestamp.Date, " .
            "   User = ts.DocumentId " .
            "}";

        $this->searchEngineType = SearchEngineType::corax();
    }
}
