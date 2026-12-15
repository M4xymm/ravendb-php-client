<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9103Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_9103Test extends RemoteTestBase
{
    public function testProjectingFromIndexFieldWithGroupPropertyShouldWork(): void
    {
        $store = $this->getDocumentStore("t18_9103");
        try {
            (new Model_Info())->execute($store);

            $session = $store->openSession();
            try {
                $model = new Model();
                $model->setName("Name");
                $model->setGroup("Group");
                $session->store($model);
                $session->saveChanges();

                $this->waitForIndexing($store);

                $infos = $session->advanced()->documentQuery(ModelInfo::class, Model_Info::class)
                    ->selectFields(ModelInfo::class)
                    ->toList();

                $this->assertCount(1, $infos);
                $this->assertEquals("Name", $infos[0]->getName());
                $this->assertEquals("Group", $infos[0]->getGroup());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
