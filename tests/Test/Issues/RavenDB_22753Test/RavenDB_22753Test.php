<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22753Test;

use RavenDB\Constants\ConfigurationIndexes;
use RavenDB\Documents\Indexes\AbstractIndexCreationTaskArray;
use RavenDB\Documents\Indexes\IndexCreation;
use RavenDB\Documents\Operations\Indexes\GetIndexesOperation;
use tests\RavenDB\RemoteTestBase;

class RavenDB_22753Test extends RemoteTestBase
{
    public function testMustSendSearchEngineType(): void
    {
        $store = $this->getDocumentStore("t18_22753");
        try {
            IndexCreation::createIndexes(AbstractIndexCreationTaskArray::fromArray([new Users_ByName()]), $store);

            $indexDefinitions = $store->maintenance()->send(new GetIndexesOperation(0, 1));
            $configuration = $indexDefinitions[0]->getConfiguration();

            $this->assertArrayHasKey(ConfigurationIndexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE, $configuration);
            $this->assertEquals("Corax", $configuration[ConfigurationIndexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE]);
        } finally {
            $store->close();
        }
    }
}
