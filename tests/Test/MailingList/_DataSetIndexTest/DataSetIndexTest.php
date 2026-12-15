<?php

namespace tests\RavenDB\Test\MailingList\_DataSetIndexTest;

use DateTime;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentQueryInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\OrderingType;
use tests\RavenDB\RavenTestHelper;
use tests\RavenDB\RemoteTestBase;

class DataSetIndexTest extends RemoteTestBase
{
    private const MAX_NUMBER_OF_ITEMS_IN_DATA_SET = 50;

    public function testCanExecuteQueryLazily(): void
    {
        $store = $this->getDocumentStore("t18_data_set_index");
        try {
            (new DataSetIndex())->execute($store);

            $this->createDataSet($store, "stations/rtl", "T1");
            $this->createDataSet($store, "stations/rtl", "T2");
            $this->createDataSet($store, "stations/energy", "EX");

            $session = $store->openSession();
            try {
                $result = $this->query($session)->toList();
                $this->assertEquals("songs/50", $result[0]->getSongId());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $result = $this->query($session)->lazily()->getValue();
                $this->assertEquals("songs/50", $result[0]->getSongId());
            } finally {
                $session->close();
            }

            RavenTestHelper::assertNoIndexErrors($store);
        } finally {
            $store->close();
        }
    }

    private function query(DocumentSessionInterface $session): DocumentQueryInterface
    {
        return $session->advanced()->documentQuery(DataSetIndexResult::class, DataSetIndex::class)
            ->waitForNonStaleResults()
            ->addOrder("Split_N1", true, OrderingType::double())
            ->selectFields(DataSetIndexResult::class, "songId", "attributes", "setId")
            ->take(1024);
    }

    private function createDataSet(DocumentStoreInterface $store, string $stationId, string $datasetKey): void
    {
        $set = new DataSet();
        $set->id = $stationId . "/test/" . $datasetKey;
        $set->stationId = $stationId;
        $set->date = new DateTime();
        for ($x = 1; $x <= self::MAX_NUMBER_OF_ITEMS_IN_DATA_SET; $x++) {
            $set->items[] = [
                "songId" => "songs/" . $x,
                "attributes" => [
                    ["name" => "Split_N1", "value" => $x * 0.99],
                    ["name" => "Split_N4", "value" => $x * 0.01],
                    ["name" => "SoundCode", "value" => "Rock"],
                    ["name" => "Kat", "value" => "T" . $x],
                ],
            ];
        }

        $session = $store->openSession();
        try {
            $session->store($set);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
