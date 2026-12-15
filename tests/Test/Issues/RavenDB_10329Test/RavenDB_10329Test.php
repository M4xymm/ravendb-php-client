<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10329Test;

use RavenDB\Documents\Queries\Facets\FacetBuilderInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10329Test extends RemoteTestBase
{
    public function testCanGetFacetsOnFieldsWithNamesThatAreReservedKeywords(): void
    {
        $store = $this->getDocumentStore("t17b_10329");
        try {
            $session = $store->openSession();
            try {
                foreach (["john" => 1, "ringo" => 1, "george" => 2, "paul" => 2] as $name => $group) {
                    $user = new User();
                    $user->Name = $name;
                    $user->Group = $group;
                    $session->store($user);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            (new UsersIndex())->execute($store);
            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $result = $session->query(User::class, UsersIndex::class)
                    ->aggregateBy(function (FacetBuilderInterface $f) {
                        $f->byField("Group");
                    })
                    ->execute();

                $this->assertCount(1, $result);
                $this->assertArrayHasKey("Group", $result);

                $values = $result["Group"]->getValues();
                $this->assertCount(2, $values);
                $this->assertEquals("1", $values[0]->getRange());
                $this->assertEquals(2, $values[0]->getCount());
                $this->assertEquals("2", $values[1]->getRange());
                $this->assertEquals(2, $values[1]->getCount());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
