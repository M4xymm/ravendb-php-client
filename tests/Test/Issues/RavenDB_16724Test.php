<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Operations\Revisions\ConfigureRevisionsOperation;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16724Test extends RemoteTestBase
{
    public function testCanIncrementNumberOfRequests(): void
    {
        $store = $this->getDocumentStore("t8_16724");
        try {
            $id = "users/Hibernating";

            $configuration = new RevisionsConfiguration();
            $collectionConfiguration = new RevisionsCollectionConfiguration();
            $collectionConfiguration->setDisabled(false);
            $configuration->setCollections(["Users" => $collectionConfiguration]);
            $store->maintenance()->send(new ConfigureRevisionsOperation($configuration));

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Hibernating");
                $session->store($user, $id);
                $session->saveChanges();

                $session->advanced()->attachments()->store($id, "invoice.pdf", "Rhinos", "application/pdf");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $metadatas = $session->advanced()->revisions()->getMetadataFor($id);
                $this->assertCount(2, $metadatas);
                $changeVector = $metadatas[0]->getString(DocumentsMetadata::CHANGE_VECTOR);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->advanced()->revisions()->getBeforeDate(User::class, $id, new DateTime()));
                $this->assertNotNull($session->advanced()->revisions()->get(User::class, $changeVector));
                $this->assertNotEmpty($session->advanced()->revisions()->get(User::class, [$changeVector]));

                $this->assertNotNull($session->advanced()->attachments()->get($id, "invoice.pdf"));

                $this->assertEquals(4, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
