<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4729Test;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class RavenDB_4729Test extends RemoteTestBase
{
    public function testCanSaveModifyEntityThatHasUntrackedProperties(): void
    {
        $store = $this->getDocumentStore("t16_4729");
        try {
            $store->getRequestExecutor()->execute(
                new PutDocumentCommand("users/1", null, ["firstName" => "Nick", "lastName" => null])
            );

            $session = $store->openSession();
            try {
                $user = $session->load(TestUser::class, "users/1");
                $user->setFirstName("Bob");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $command = GetDocumentsCommand::forSingleDocument("users/1");
            $store->getRequestExecutor()->execute($command);
            $document = $command->getResult()->getResults()[0];

            $this->assertEquals("Bob", $document["firstName"]);
            $this->assertArrayHasKey("lastName", $document);
        } finally {
            $store->close();
        }
    }
}
