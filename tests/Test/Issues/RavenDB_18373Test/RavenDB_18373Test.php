<?php

namespace tests\RavenDB\Test\Issues\RavenDB_18373Test;

use PHPUnit\Framework\Attributes\DataProvider;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\Indexes\StopIndexingOperation;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\IndexesWaitOptsBuilder;
use RavenDB\Documents\Session\SessionOptions;
use RavenDB\Documents\Session\TransactionMode;
use RavenDB\Exceptions\RavenTimeoutException;
use RavenDB\Type\Duration;
use tests\RavenDB\RemoteTestBase;

class RavenDB_18373Test extends RemoteTestBase
{
    public static function transactionModes(): array
    {
        return [
            "cluster wide" => [TransactionMode::clusterWide()],
            "single node" => [TransactionMode::singleNode()],
        ];
    }

    #[DataProvider("transactionModes")]
    public function testWaitingForIndexDoesntWorkForClusterWideTransaction(TransactionMode $transactionMode): void
    {
        $store = $this->getDocumentStore("t18_18373_store_" . $transactionMode->getValue());
        try {
            $index = new Simple_Map_Index();
            $index->execute($store);
            $store->maintenance()->send(new StopIndexingOperation());

            $session = $this->openSessionWaitingForIndexes($store, $transactionMode);
            try {
                $session->store(new TestObj(), "testObjs/0");

                try {
                    $session->saveChanges();
                    $this->fail("Expected RavenTimeoutException");
                } catch (RavenTimeoutException $error) {
                    $this->assertStringContainsString("total stale indexes: 1 (" . $index->getIndexName() . ")", $error->getMessage());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DataProvider("transactionModes")]
    public function testWaitingForIndexDoesntWorkForClusterWideTransactionDelete(TransactionMode $transactionMode): void
    {
        $store = $this->getDocumentStore("t18_18373_delete_" . $transactionMode->getValue());
        try {
            (new Simple_Map_Index())->execute($store);

            $session = $this->openSessionWaitingForIndexes($store, $transactionMode);
            try {
                $session->store(new TestObj(), "testObjs/0");
                $session->store(new TestObj(), "testObjs/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store, null, Duration::ofSeconds(15));
            $store->maintenance()->send(new StopIndexingOperation());

            $session = $this->openSessionWaitingForIndexes($store, $transactionMode);
            try {
                $session->delete("testObjs/0");

                $this->expectException(RavenTimeoutException::class);
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function openSessionWaitingForIndexes(DocumentStoreInterface $store, TransactionMode $transactionMode): DocumentSessionInterface
    {
        $options = new SessionOptions();
        $options->setTransactionMode($transactionMode);
        $session = $store->openSession($options);
        $session->advanced()->waitForIndexesAfterSaveChanges(
            fn(IndexesWaitOptsBuilder $builder) => $builder->withTimeout(Duration::ofSeconds(3))->throwOnTimeout(true)
        );
        return $session;
    }
}
