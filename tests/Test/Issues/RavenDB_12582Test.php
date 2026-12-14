<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\PatchCommand;
use RavenDB\Documents\Operations\PatchRequest;
use RavenDB\Documents\Operations\PatchResult;
use RavenDB\Documents\Operations\PatchStatus;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_12582Test extends RemoteTestBase
{
    public function testPatchOperationShouldReceiveCompleteInformation(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store);

            $result = $this->patch($store, "this.name = \"Sasha\"", true);
            $this->assertEquals(PatchStatus::patched(), $result->getStatus());
            $this->assertNotNull($result->getModifiedDocument());
            $this->assertEquals("Sasha", $result->getModifiedDocument()["name"]);
            $this->assertNotNull($result->getDebug());
            $this->assertNotNull($result->getLastModified());
            $this->assertNotEmpty($result->getChangeVector());
            $this->assertEquals("Users", $result->getCollection());

            $this->storeUser($store);

            $result = $this->patch($store, "this.name = \"Alexander\"", false);
            $this->assertEquals(PatchStatus::notModified(), $result->getStatus());
            $this->assertNotNull($result->getModifiedDocument());
            $this->assertNull($result->getDebug());
            $this->assertNull($result->getChangeVector());
            $this->assertNull($result->getCollection());
            $this->assertNull($result->getLastModified());
        } finally {
            $store->close();
        }
    }

    private function storeUser(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->setName("Alexander");
            $session->store($user, "users/1");
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function patch(DocumentStoreInterface $store, string $script, bool $returnDebugInformation): PatchResult
    {
        $command = new PatchCommand($store->getConventions(), "users/1", null, PatchRequest::forScript($script), null,
            false, $returnDebugInformation, false);
        $store->getRequestExecutor()->execute($command);
        return $command->getResult();
    }
}
