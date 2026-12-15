<?php

namespace tests\RavenDB\Test\Bugs\_DocumentWithNaNTest;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class DocumentWithNaNTest extends RemoteTestBase
{
    public function testCanSaveAndLoadNonFiniteFloats(): void
    {
        $store = $this->getDocumentStore('dtnan_document_with_nan');
        try {
            $session = $store->openSession();
            try {
                $number = new Number();
                $number->setPositive(INF);
                $number->setNegative(-INF);
                $number->setUntyped(NAN);
                $number->setRenamed(-INF);
                $number->setValues([NAN, INF, -INF, 1.5]);
                $session->store($number, 'numbers/1');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $bulkInsert = $store->bulkInsert();
            try {
                $number = new Number();
                $number->setPositive(INF);
                $number->setNegative(-INF);
                $number->setUntyped(NAN);
                $number->setRenamed(-INF);
                $number->setValues([NAN, INF, -INF, 1.5]);
                $bulkInsert->store($number, 'numbers/2');
            } finally {
                $bulkInsert->close();
            }

            foreach (['numbers/1', 'numbers/2'] as $id) {
                $raw = $this->getRawDocument($store, $id);
                $this->assertSame(['NaN', 'Infinity', '-Infinity', 'NaN', '-Infinity'], [$raw['fNumber'], $raw['positive'], $raw['negative'], $raw['untyped'], $raw['Renamed']]);
                $this->assertSame(['NaN', 'Infinity', '-Infinity', 1.5], $raw['values']);

                $session = $store->openSession();
                try {
                    $loaded = $session->load(Number::class, $id);
                    $this->assertNan($loaded->getFNumber());
                    $this->assertSame(INF, $loaded->getPositive());
                    $this->assertSame(-INF, $loaded->getNegative());
                    $this->assertSame('NaN', $loaded->getUntyped());
                    $this->assertSame(-INF, $loaded->getRenamed());
                    $this->assertNan($loaded->getValues()[0]);
                    $this->assertSame([INF, -INF, 1.5], array_slice($loaded->getValues(), 1));
                    $this->assertEmpty($session->advanced()->whatChanged());
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }

    private function getRawDocument(DocumentStoreInterface $store, string $id): array
    {
        $command = GetDocumentsCommand::forSingleDocument($id);
        $store->getRequestExecutor()->execute($command);
        return $command->getResult()->getResults()[0];
    }
}
