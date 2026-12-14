<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Operations\PatchOperation;
use RavenDB\Documents\Operations\PatchRequest;
use tests\RavenDB\Infrastructure\Entity\Person;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8710Test extends RemoteTestBase
{
    public function testCanOverwrite(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $person = new Person();
                $person->setName("John Doe");
                $session->store($person, "people/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $operation = new PatchOperation("people/1", null,
                PatchRequest::forScript("this.NewField = 'new value'; console.log('foo')"));

            $requestExecutor = $store->getRequestExecutor();
            $command = $operation->getCommand($store, $store->getConventions(), $requestExecutor->getCache(), true);
            $requestExecutor->execute($command);

            $this->assertEquals("foo", $command->getResult()->getDebug()["Info"][0]);
        } finally {
            $store->close();
        }
    }
}
