<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10720Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_10720Test extends RemoteTestBase
{
    public function testCanSaveDocumentWithMetadata(): void
    {
        $store = $this->getDocumentStore("t15_10720");
        try {
            $session = $store->openSession();
            try {
                $entity = new User();
                $session->store($entity);
                $session->advanced()->getMetadataFor($entity)->put("property--length-19", true);
                $session->saveChanges();
                $id = $entity->id;
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $entity = $session->load(User::class, $id);
                $this->assertTrue($session->advanced()->getMetadataFor($entity)->get("property--length-19"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
