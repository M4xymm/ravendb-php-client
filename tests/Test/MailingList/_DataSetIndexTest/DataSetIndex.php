<?php

namespace tests\RavenDB\Test\MailingList\_DataSetIndexTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldStorage;

class DataSetIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from set in docs.DataSets from item in set.items select new { songId = item.songId, setId = Id(set), stationId = set.stationId, date = set.date, attributes = item.attributes, _ = \"ignore\" }";
        $this->reduce = "from result in results group result by new { result.songId, result.stationId } into g select new { " .
            "songId = g.Key.songId, " .
            "stationId = g.Key.stationId, " .
            "date = g.OrderByDescending(x => x.date).Select(x => x.date).FirstOrDefault(), " .
            "setId = g.OrderByDescending(x => x.date).Select(x => x.setId).FirstOrDefault(), " .
            "attributes = g.OrderByDescending(x => x.date).First().attributes, " .
            "_ = ((IEnumerable<dynamic>)g.OrderByDescending(x => x.date).First().attributes).Select(x => CreateField(x.name, x.value)) }";
        $this->store("songId", FieldStorage::yes());
        $this->store("setId", FieldStorage::yes());
        $this->store("attributes", FieldStorage::yes());
        $this->store("stationId", FieldStorage::yes());
        $this->getConfiguration()["Indexing.Corax.Static.ComplexFieldIndexingBehavior"] = "Skip";
    }
}
