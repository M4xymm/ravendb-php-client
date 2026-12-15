<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\Batches\PatchCommandData;
use RavenDB\Documents\Operations\PatchRequest;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Test\Issues\RavenDB_10566Test\Item;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10566Test extends RemoteTestBase
{
    public function testShouldBeAvailable(): void
    {
        $store = $this->getDocumentStore();
        try {
            $name = '';
            $store->addAfterSaveChangesListener(function($sender, $event) use (&$name) {
                $name =  $event->getDocumentMetadata()->get("Name");
            });

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Oren");

                $session->store($user, "users/oren");
                $metadata = $session->advanced()->getMetadataFor($user);
                $metadata->put("Name", "FooBar");

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertEquals("FooBar", $name);
        } finally {
            $store->close();
        }
    }

    public function testCanPatchDictionaryUsingArgs(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Item(), "items/first");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $patch = PatchRequest::forScript("this.items[args.Key] = args.Value;");
                $patch->setValues(["Key" => "A", "Value" => "B"]);
                $session->advanced()->defer(new PatchCommandData("items/first", null, $patch, null));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = new Item();
                $session->store($item, "items/first");
                $session->advanced()->getMetadataFor($item)->put("Items", ["lang" => "en"]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = $session->load(Item::class, "items/first");
                $this->assertEquals("en", $session->advanced()->getMetadataFor($item)->get("Items")["lang"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanUseObjectsInMetadata(): void
    {
        $store = $this->getDocumentStore("t15_10566");
        try {
            $session = $store->openSession();
            try {
                $item = new Item();
                $session->store($item, "items/first");
                $session->advanced()->getMetadataFor($item)->put("Items", ["lang" => "en"]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = $session->load(Item::class, "items/first");
                $metadata = $session->advanced()->getMetadataFor($item);
                $this->assertEquals("en", $metadata->get("Items")["lang"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
