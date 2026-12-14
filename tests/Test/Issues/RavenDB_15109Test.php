<?php

namespace tests\RavenDB\Test\Issues;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_15109Test extends RemoteTestBase
{
    public function testBulkIncrementNewCounterShouldAddCounterNameToMetadata(): void
    {
        $store = $this->getDocumentStore("t10_15109");
        try {
            $bulkInsert = $store->bulkInsert();
            $user = new User();
            $user->setName("Aviv1");
            $bulkInsert->store($user);
            $id = $user->getId();

            $counter = $bulkInsert->countersFor($id);
            for ($i = 1; $i <= 10; $i++) {
                $counter->increment(strval($i), $i);
            }
            $bulkInsert->close();

            $session = $store->openSession();
            try {
                $this->assertCount(10, $session->countersFor($id)->getAll());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, $id);
                $counters = $session->advanced()->getCountersFor($user);
                $this->assertNotNull($counters);
                $this->assertCount(10, $counters);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
