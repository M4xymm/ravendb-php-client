<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\ServerWide\Operations\CreateDatabaseOperation;
use RavenDB\ServerWide\Operations\DeleteDatabasesOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10666Test extends RemoteTestBase
{
    public function testDocumentSessionAttachments_ShouldRespectSessionDatabase(): void
    {
        $store = $this->getDocumentStore("t8_10666");
        try {
            $dbName = $store->getDatabase() . "_myCustomDB";
            $record = new DatabaseRecord();
            $record->setDatabaseName($dbName);
            $store->maintenance()->server()->send(new CreateDatabaseOperation($record));
            try {
                $session = $store->openSession($dbName);
                try {
                    $user = new User();
                    $user->setName("Jerry");
                    $session->store($user, "users/1-A");
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $fileName = "001.txt";
                $file = fopen('php://temp', 'r+');
                fwrite($file, "1010011010");
                rewind($file);

                $session = $store->openSession($dbName);
                try {
                    $session->advanced()->attachments()->store("users/1-A", $fileName, $file, "text");
                    $session->saveChanges();
                } finally {
                    $session->close();
                    fclose($file);
                }

                $session = $store->openSession($dbName);
                try {
                    $this->assertTrue($session->advanced()->attachments()->exists("users/1-A", $fileName));

                    $attachment = $session->advanced()->attachments()->get("users/1-A", $fileName);
                    $this->assertEquals("1010011010", $attachment->getData());

                    $details = $attachment->getDetails();
                    $this->assertEquals($fileName, $details->getName());
                    $this->assertEquals("text", $details->getContentType());
                    $this->assertEquals("users/1-A", $details->getDocumentId());
                    $this->assertNotNull($details->getHash());
                    $this->assertNotNull($details->getSize());
                    $this->assertNotNull($details->getChangeVector());
                } finally {
                    $session->close();
                }
            } finally {
                $store->maintenance()->server()->send(new DeleteDatabasesOperation($dbName, true));
            }
        } finally {
            $store->close();
        }
    }
}
