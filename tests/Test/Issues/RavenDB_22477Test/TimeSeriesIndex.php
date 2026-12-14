<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use RavenDB\Documents\Indexes\SearchEngineType;
use RavenDB\Documents\Indexes\TimeSeries\AbstractMultiMapTimeSeriesIndexCreationTask;

class TimeSeriesIndex extends AbstractMultiMapTimeSeriesIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();

        foreach (["Heartrate", "Heartrate@By6Hours", "Heartrate@By1Day", "Heartrate@By30Minutes", "Heartrate@By1Hour"] as $timeSeries) {
            $this->addMap("from ts in timeSeries.Users['" . $timeSeries . "'] " .
                "from entry in ts.Entries " .
                "select new { " .
                "   Name = ts.Name, " .
                "   Value = entry.Value, " .
                "   Start = ts.Start, " .
                "   End = ts.End " .
                "}");
        }

        $this->searchEngineType = SearchEngineType::corax();
    }
}
