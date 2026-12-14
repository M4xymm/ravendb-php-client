<?php

namespace tests\RavenDB\Test\Client\Queries;

use DateTime;
use Random\Engine\Mt19937;
use Random\Randomizer;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Client\Queries\_InQueryTest\Foo;

class InQueryTest extends RemoteTestBase
{
    public function testCanQueryDatesViaInQuery(): void
    {
        $randomizer = new Randomizer(new Mt19937(1337));
        $randomItems = [];
        for ($i = 0; $i < 10; $i++) {
            $seconds = $randomizer->getInt(-62135596800, 253402300799);
            $microseconds = $randomizer->getInt(0, 999999);
            $randomItems[] = new Foo(DateTime::createFromFormat('U.u', sprintf('%d.%06d', $seconds, $microseconds)));
        }
        $randomItems[] = new Foo();

        $store = $this->getDocumentStore('InQueryTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                foreach ($randomItems as $item) {
                    $session->store($item);
                }
                $session->saveChanges();

                $datesToQuery = [$randomItems[0]->date, $randomItems[3]->date, $randomItems[7]->date];

                $results = $session->advanced()->documentQuery(Foo::class)
                    ->whereIn("date", $datesToQuery)
                    ->waitForNonStaleResults()
                    ->toList();
                $this->assertCount(3, $results);

                $results = $session->advanced()->documentQuery(Foo::class)
                    ->whereIn("date", [...$datesToQuery, null])
                    ->waitForNonStaleResults()
                    ->toList();
                $this->assertCount(4, $results);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
