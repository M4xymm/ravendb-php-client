<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\ServerWide\DatabaseRecord;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_12665Test extends RemoteTestBase
{
    protected function customizeDbRecord(DatabaseRecord &$dbRecord): void
    {
        $dbRecord->setSupportedFeatures(["ThrowRevisionKeyTooBigFix", "HashedRevisionPk", "PullReplicationCompositeChangeVectors"]);
    }

    public function testEntityShouldNotBeMarkedAsChangedWhenItContainsControlCharacters(): void
    {
        $store = $this->getDocumentStore("t8_12665");
        try {
            $session = $store->openSession();
            try {
                $entity = new User();
                $entity->setName("ent");
                $session->store($entity);
                $session->advanced()->attachments()->store($entity, chr(1), "");
                $session->saveChanges();

                $numberOfRequests = $session->advanced()->getNumberOfRequests();
                $session->saveChanges();
                $this->assertEquals($numberOfRequests, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
