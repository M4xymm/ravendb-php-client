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

                $listKeys = new Item();
                $listKeys->setAttributes(ObjectMap::fromArray(['a', 'b']));
                $children = new ItemMap();
                $children->offsetSet(0, new Item());
                $listKeys->setChildren($children);
                $session->store($listKeys, 'items/listKeys');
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
            $this->assertSame('object', $this->storedType($store, 'items/listKeys', 'attributes'));
            $this->assertSame('object', $this->storedType($store, 'items/listKeys', 'children'));

            $session = $store->openSession();
            try {
                $empty = $session->load(Item::class, 'items/empty');
                $this->assertInstanceOf(ObjectMap::class, $empty->getAttributes());
                $this->assertCount(0, $empty->getAttributes());
                $this->assertInstanceOf(ItemMap::class, $empty->getChildren());
                $this->assertCount(0, $empty->getChildren());

                $filled = $session->load(Item::class, 'items/filled');
                $this->assertSame(['color' => 'red', 1 => 'one'], $filled->getAttributes()->getArrayCopy());

                $listKeys = $session->load(Item::class, 'items/listKeys');
                $this->assertSame(['a', 'b'], $listKeys->getAttributes()->getArrayCopy());
                $this->assertInstanceOf(Item::class, $listKeys->getChildren()[0]);

                $this->assertFalse($session->advanced()->hasChanges());
                $filled->getAttributes()->offsetSet('size', 'L');
                $this->assertTrue($session->advanced()->hasChanges());

                $listKeys->getAttributes()->offsetSet(2, 'c');
                $this->assertArrayHasKey('items/listKeys', $session->advanced()->whatChanged());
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

    public function testStdClassAndArrayObjectPropertiesRoundTrip(): void
    {
        $store = $this->getDocumentStore('sgap_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                $filled = new DynamicItem();
                $filled->setExtra((object) ['color' => 'red', 'size' => 2]);
                $filled->setBag(new \ArrayObject(['a' => 1, 'b' => 'two']));
                $session->store($filled, 'dynamicItems/filled');

                $empty = new DynamicItem();
                $empty->setExtra(new \stdClass());
                $empty->setBag(new \ArrayObject());
                $session->store($empty, 'dynamicItems/empty');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertSame('object', $this->storedType($store, 'dynamicItems/empty', 'extra', 'DynamicItems'));
            $this->assertSame('object', $this->storedType($store, 'dynamicItems/empty', 'bag', 'DynamicItems'));

            $session = $store->openSession();
            try {
                $filled = $session->load(DynamicItem::class, 'dynamicItems/filled');
                $this->assertEquals((object) ['color' => 'red', 'size' => 2], $filled->getExtra());
                $this->assertSame(['a' => 1, 'b' => 'two'], $filled->getBag()->getArrayCopy());

                $empty = $session->load(DynamicItem::class, 'dynamicItems/empty');
                $this->assertEquals(new \stdClass(), $empty->getExtra());
                $this->assertCount(0, $empty->getBag());

                $this->assertFalse($session->advanced()->hasChanges());
                $filled->getExtra()->color = 'blue';
                $this->assertTrue($session->advanced()->hasChanges());

                $projected = $session->advanced()
                    ->rawQuery(\stdClass::class, 'from DynamicItems as i where id() = $id select { color: i.extra.color, b: i.bag.b }')
                    ->addParameter('id', 'dynamicItems/filled')
                    ->waitForNonStaleResults()
                    ->toList();
                $this->assertEquals([(object) ['color' => 'red', 'b' => 'two']], $projected);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function storedType($store, string $id, string $field, string $collection = 'Items'): string
    {
        $session = $store->openSession();
        try {
            $kind = 'Array.isArray(i.' . $field . ') ? "array" : typeof i.' . $field;
            return $session->advanced()
                ->rawQuery(StoredKind::class, 'from ' . $collection . ' as i where id() = $id select { kind: ' . $kind . ' }')
                ->addParameter('id', $id)
                ->waitForNonStaleResults()
                ->single()
                ->kind;
        } finally {
            $session->close();
        }
    }
}
