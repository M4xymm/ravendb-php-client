<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Operations\PatchOperation;
use RavenDB\Documents\Operations\PatchRequest;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9993Test extends RemoteTestBase
{
    public function testCanHaveArrayInMetadata(): void
    {
        $expected = [
            "ArticleSorts/108361/-/S20-070",
            "suppliers/Import/ROYALFLOWERS",
            "suppliers/Import/8714231212171",
            "packagings/Base/535",
            "features/base/6167",
            "features/base/6503",
            "features/base/5102",
            "features/base/7950",
            "features/base/4854",
            "locations/1",
            "Currencies/Base/2",
        ];

        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), "purchases/181972");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $store->operations()->send(new PatchOperation("purchases/181972", null, PatchRequest::forScript(
                "this[\"@metadata\"][\"Object-Relations\"] = " . json_encode($expected) . ";"
            )));

            $session = $store->openSession();
            try {
                $loaded = $session->load(User::class, "purchases/181972");
                $session->saveChanges();

                $metadata = $session->advanced()->getMetadataFor($loaded);
                $this->assertTrue($metadata->containsKey("Object-Relations"));
                $this->assertEquals($expected, $metadata->get("Object-Relations"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
