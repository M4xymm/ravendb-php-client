<?php

namespace tests\RavenDB\Test\Client\_EmptyMapTest;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\Session\JavaScriptMap;
use RavenDB\Type\ObjectMap;
use tests\RavenDB\RemoteTestBase;

class EmptyMapTest extends RemoteTestBase
{
    public function testEmptyAndNonEmptyMapsRoundTrip(): void
    {
        $store = $this->getDocumentStore('map_round_trip');
        try {
            $session = $store->openSession();
            try {
                $empty = new Item();
                $empty->setAttributes(new ObjectMap());
                $empty->setChildren(new ItemMap());
                $session->store($empty, 'items/empty');

                $filled = new Item();
                $filled->setAttributes(ObjectMap::fromArray(['color' => 'red', '1' => 'one']));
                $session->store($filled, 'items/filled');
                $session->saveChanges();
                $this->assertFalse($session->advanced()->hasChanges());
            } finally {
                $session->close();
            }

            $bulkInsert = $store->bulkInsert();
            try {
                $bulk = new Item();
                $bulk->setAttributes(new ObjectMap());
                $bulkInsert->store($bulk, 'items/bulk');
            } finally {
                $bulkInsert->close();
            }

            $this->assertSame('object', $this->storedType($store, 'items/empty', 'attributes'));
            $this->assertSame('object', $this->storedType($store, 'items/empty', 'children'));
            $this->assertSame('object', $this->storedType($store, 'items/filled', 'attributes'));
            $this->assertSame('object', $this->storedType($store, 'items/bulk', 'attributes'));

            $session = $store->openSession();
            try {
                $empty = $session->load(Item::class, 'items/empty');
                $this->assertInstanceOf(ObjectMap::class, $empty->getAttributes());
                $this->assertCount(0, $empty->getAttributes());
                $this->assertInstanceOf(ItemMap::class, $empty->getChildren());
                $this->assertCount(0, $empty->getChildren());

                $filled = $session->load(Item::class, 'items/filled');
                $this->assertSame(['color' => 'red', 1 => 'one'], $filled->getAttributes()->getArrayCopy());

                $this->assertFalse($session->advanced()->hasChanges());
                $filled->getAttributes()->offsetSet('size', 'L');
                $this->assertTrue($session->advanced()->hasChanges());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testPatchObjectOnEmptyMap(): void
    {
        $store = $this->getDocumentStore('map_patch_object');
        try {
            $session = $store->openSession();
            try {
                $item = new Item();
                $item->setAttributes(new ObjectMap());
                $session->store($item, 'items/1');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject('items/1', 'attributes', function (JavaScriptMap $map) {
                    $map->put('color', 'red');
                });
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $item = $session->load(Item::class, 'items/1');
                $this->assertSame(['color' => 'red'], $item->getAttributes()->getArrayCopy());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testPutEmptyDocument(): void
    {
        $store = $this->getDocumentStore('map_empty_document');
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand('empty/1', null, []));

            $command = GetDocumentsCommand::forSingleDocument('empty/1');
            $store->getRequestExecutor()->execute($command);
            $this->assertCount(1, $command->getResult()->getResults());
        } finally {
            $store->close();
        }
    }

    public function testMapStoredAsNullStaysUnchanged(): void
    {
        $store = $this->getDocumentStore('map_legacy_null');
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand('items/1', null, [
                'attributes' => null,
                'children' => null,
                '@metadata' => ['@collection' => 'Items', 'Raven-PHP-Type' => Item::class],
            ]));

            $session = $store->openSession();
            try {
                $item = $session->load(Item::class, 'items/1');
                $this->assertNull($item->getAttributes());
                $this->assertFalse($session->advanced()->hasChanges());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storedType($store, string $id, string $field): string
    {
        $session = $store->openSession();
        try {
            $kind = 'Array.isArray(i.' . $field . ') ? "array" : typeof i.' . $field;
            return $session->advanced()
                ->rawQuery(StoredKind::class, 'from Items as i where id() = $id select { kind: ' . $kind . ' }')
                ->addParameter('id', $id)
                ->waitForNonStaleResults()
                ->single()
                ->kind;
        } finally {
            $session->close();
        }
    }
}
