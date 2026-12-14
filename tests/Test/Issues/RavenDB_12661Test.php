<?php

namespace tests\RavenDB\Test\Issues;

use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_12661Test extends RemoteTestBase
{
    #[DoesNotPerformAssertions]
    public function testCan_delete_simple_attachment(): void
    {
        $store = $this->getDocumentStore("t8_12661");
        try {
            $session = $store->openSession();
            try {
                $document = new User();
                $document->setId("docs/1");
                $session->store($document);
                $session->advanced()->attachments()->store($document, "test.txt", "", "text/plain");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $document = $session->load(User::class, "docs/1");
                $session->advanced()->attachments()->delete($document, "test.txt");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
