<?php

namespace tests\RavenDB\Test\Issues\RavenDB_25368Test;

use RavenDB\Documents\Operations\Revisions\ConfigureRevisionsOperation;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use tests\RavenDB\RemoteTestBase;

class RavenDB_25368Test extends RemoteTestBase
{
    public function testLoadedRevisionsBecomingBatchCommandsAndChangesTheDoc(): void
    {
        $id = 'testObjs/1-A';
        $store = $this->getDocumentStore('revisions_25368');
        try {
            $configuration = new RevisionsConfiguration();
            $configuration->setCollections([
                $store->getConventions()->getCollectionNameForClass(TestObjV1::class) => new RevisionsCollectionConfiguration(),
            ]);
            $store->maintenance()->send(new ConfigureRevisionsOperation($configuration));

            $session = $store->openSession();
            try {
                $testObj = new TestObjV1();
                $testObj->setVersion('v1');
                $session->store($testObj, $id);
                $session->saveChanges();

                $testObj->setVersion('v2');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $obj = $session->load(TestObjV2::class, $id);
                $session->advanced()->revisions()->getFor(TestObjV2::class, $obj->getId());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $testObj = $session->load(TestObjV1::class, $id);
                $this->assertEquals('v2', $testObj->getVersion());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
