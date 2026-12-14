<?php

namespace tests\RavenDB\Test\Client\Streaming;

use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Client\Streaming\_QueryIntoStreamTest\Employee;
use tests\RavenDB\Test\Client\Streaming\_QueryIntoStreamTest\EmployeeIndex;

class QueryIntoStreamTest extends RemoteTestBase
{
    public function testDocumentQueryWithToStream(): void
    {
        $store = $this->getDocumentStore('QueryIntoStreamTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                foreach (["Aviv", "Robert", "Robert", "Maxim", "Karmel", "Grisha", "Robert"] as $firstName) {
                    $session->store(new Employee($firstName));
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }
            (new EmployeeIndex())->execute($store);
            $this->waitForIndexing($store);

            $output = fopen('php://memory', 'w+');
            try {
                $session = $store->openSession();
                try {
                    $query = $session->advanced()
                        ->documentQuery(Employee::class, EmployeeIndex::class)
                        ->whereEquals("firstName", "Robert");
                    $session->advanced()->streamInto($query, $output);
                } finally {
                    $session->close();
                }

                rewind($output);
                $results = json_decode(stream_get_contents($output), true, flags: JSON_THROW_ON_ERROR)["Results"];

                $this->assertCount(3, $results);
                foreach ($results as $result) {
                    $this->assertEquals("Robert", $result["firstName"]);
                }
            } finally {
                fclose($output);
            }
        } finally {
            $store->close();
        }
    }
}
