<?php

namespace tests\RavenDB\Test\Issues\RavenDB_3632Test;

use RavenDB\Documents\DocumentStoreInterface;
use Ramsey\Uuid\Uuid;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3632Test extends RemoteTestBase
{
    public function testIncludeWithLoadAsync(): void
    {
        $store = $this->getDocumentStore("t15_3632");
        try {
            $session = $store->openSession();
            try {
                $item1 = new ListItem();
                $item2 = new ListItem();
                $session->store($item1);
                $session->store($item2);

                $list = new ListEntity();
                $list->items = [$item1->id, $item2->id];
                $session->store($list);
                $listId = $list->id;

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertIncludedItemsLoadInOneRequest($store, $listId);
        } finally {
            $store->close();
        }
    }

    public function testIncludeWithIdSetAndLoadAsync(): void
    {
        $store = $this->getDocumentStore("t15_3632");
        try {
            $listId = Uuid::uuid4()->toString();

            $session = $store->openSession();
            try {
                $item1 = new ListItem();
                $item1->id = Uuid::uuid4()->toString();
                $item2 = new ListItem();
                $item2->id = Uuid::uuid4()->toString();

                $list = new ListEntity();
                $list->id = $listId;
                $list->items = [$item1->id, $item2->id];

                $session->store($item1);
                $session->store($item2);
                $session->store($list);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->assertIncludedItemsLoadInOneRequest($store, $listId);
        } finally {
            $store->close();
        }
    }

    private function assertIncludedItemsLoadInOneRequest(DocumentStoreInterface $store, string $listId): void
    {
        $session = $store->openSession();
        try {
            $list = $session->include("items")->load(ListEntity::class, $listId);
            $items = $session->load(ListItem::class, $list->items);
            $this->assertCount(2, $items);
            $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
        } finally {
            $session->close();
        }
    }
}
