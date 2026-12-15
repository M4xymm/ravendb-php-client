<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16301Test;

use RavenDB\Documents\Queries\QueryData;
use RavenDB\Documents\Session\ConditionalLoadResult;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16301Test extends RemoteTestBase
{
    public function testCanUseConditionalLoadLazily(): void
    {
        $store = $this->getDocumentStore("t17b_16301");
        try {
            $bulkInsert = $store->bulkInsert();
            try {
                for ($i = 0; $i < 100; $i++) {
                    $bulkInsert->store(new Company());
                }
            } finally {
                $bulkInsert->close();
            }

            $session = $store->openSession();
            try {
                /** @var Result[] $ids */
                $ids = $session->advanced()->documentQuery(Company::class)
                    ->waitForNonStaleResults()
                    ->selectFields(Result::class, QueryData::customFunction("o", "{ id : id(o), changeVector : getMetadata(o)['@change-vector'] }"))
                    ->toList();

                $session->load(Company::class, array_map(fn(Result $r) => $r->id, $ids));
                $res = $session->load(Company::class, array_map(fn(Result $r) => $r->id, array_slice($ids, 0, 50)));
                $c = 0;
                foreach ($res as $company) {
                    $company->setPhone(++$c);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(Company::class, array_map(fn(Result $r) => $r->id, array_slice($ids, 90, 10)));
                $numberOfRequestsPerSession = $session->advanced()->getNumberOfRequests();

                $loads = [];
                foreach ($ids as $result) {
                    $loads[] = $session->advanced()->lazily()->conditionalLoad(Company::class, $result->id, $result->changeVector);
                }

                $session->advanced()->eagerly()->executeAllPendingLazyOperations();
                $this->assertEquals($numberOfRequestsPerSession + 1, $session->advanced()->getNumberOfRequests());

                for ($i = 0; $i < 100; $i++) {
                    $lazy = $loads[$i];
                    $this->assertFalse($lazy->isValueCreated());

                    /** @var ConditionalLoadResult $loaded */
                    $loaded = $lazy->getValue();
                    if ($i < 50) {
                        $this->assertNotNull($loaded->getEntity());
                        $this->assertEquals($ids[$i]->id, $loaded->getEntity()->getId());
                        $this->assertNotEquals($ids[$i]->changeVector, $loaded->getChangeVector());
                    } elseif ($i < 90) {
                        $this->assertNull($loaded->getEntity());
                        $this->assertEquals($ids[$i]->changeVector, $loaded->getChangeVector());
                    } else {
                        $this->assertNotNull($loaded->getEntity());
                        $this->assertEquals($ids[$i]->id, $loaded->getEntity()->getId());
                        $this->assertEquals($ids[$i]->changeVector, $loaded->getChangeVector());
                    }
                }

                $missing = $session->advanced()->lazily()->conditionalLoad(Company::class, "Companies/322-A", $ids[0]->changeVector)->getValue();
                $this->assertNull($missing->getEntity());
                $this->assertNull($missing->getChangeVector());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
