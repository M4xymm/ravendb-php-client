<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22477Test;

use PHPUnit\Framework\TestCase;
use RavenDB\Constants\ConfigurationIndexes;

class RavenDB_22477Test extends TestCase
{
    public function testIndexes_SearchEngineType_Is_Respected_Counters(): void
    {
        foreach ([new MyCounterIndex(), new AverageHeartRate(), new CounterMapReduceIndexForMultipleCounterGroups()] as $index) {
            $indexDefinition = $index->createIndexDefinition();
            $this->assertEquals("Corax", $indexDefinition->getConfiguration()[ConfigurationIndexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE]);
        }
    }

    public function testIndexes_SearchEngineType_Is_Respected_TimeSeries(): void
    {
        foreach ([new MyTsIndex(), new MyTsIndex_Strong(), new TimeSeriesIndex()] as $index) {
            $indexDefinition = $index->createIndexDefinition();
            $this->assertEquals("Corax", $indexDefinition->getConfiguration()[ConfigurationIndexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE]);
        }
    }

    public function testIndexesSearchEngineTypeIsRespectedCounters(): void
    {
        foreach ([new MyCounterIndex(), new AverageHeartRate(), new CounterMapReduceIndexForMultipleCounterGroups()] as $index) {
            $indexDefinition = $index->createIndexDefinition();
            $this->assertEquals("Corax", $indexDefinition->getConfiguration()[ConfigurationIndexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE]);
        }
    }
}
