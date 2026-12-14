<?php

namespace tests\RavenDB\Test\Querying\Where\_UsingDocumentQueryTest;

use Closure;
use DateTime;
use RavenDB\Documents\Session\DocumentQueryInterface;
use RavenDB\Type\Collection;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Querying\Where\_WhereClauseTest\IndexedUser;

class UsingDocumentQueryTest extends RemoteTestBase
{
    private function assertQuery(Closure $filter, string $expectedQuery, array $expectedParameters = []): void
    {
        $store = $this->getDocumentStore('UsingDocumentQueryTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                /** @var DocumentQueryInterface $query */
                $query = $filter($session->advanced()->documentQuery(IndexedUser::class, "IndexName"));

                $this->assertEquals($expectedQuery, $query->toString());
                $parameters = array_map(
                    fn($value) => $value instanceof Collection ? $value->getArrayCopy() : $value,
                    $query->getIndexQuery()->getQueryParameters()->getArrayCopy()
                );
                $this->assertSame($expectedParameters, $parameters);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanUnderstandSimpleEquality(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereEquals("name", "ayende", true),
            "from index 'IndexName' where exact(name = \$p0)",
            ["p0" => "ayende"]
        );
    }

    public function testCanUnderstandSimpleContains(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", ["ayende"]),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ayende"]]
        );
    }

    public function testCanUnderstandArrayContains(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", ["ryan", "heath"]),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ryan", "heath"]]
        );
    }

    public function testCanUnderstandArrayContainsWithPhrase(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", ["ryan", "heath here"]),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ryan", "heath here"]]
        );
    }

    public function testCanUnderstandArrayContainsWithZeroElements(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", []),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => []]
        );
    }

    public function testCanUnderstandEnumerableContains(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", Collection::fromArray(["ryan", "heath"])),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ryan", "heath"]]
        );
    }

    public function testNoOpShouldProduceEmptyString(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q,
            "from index 'IndexName'"
        );
    }

    public function testCanUnderstandArrayContainsWithOneElement(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", ["ryan"]),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ryan"]]
        );
    }

    public function testCanUnderstandSimpleContainsWithVariable(): void
    {
        $ayende = "ayende" . 1;

        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereIn("name", [$ayende]),
            "from index 'IndexName' where name in (\$p0)",
            ["p0" => ["ayende1"]]
        );
    }

    public function testCanUnderstandAnd(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q
                ->whereEquals("name", "ayende")
                ->andAlso()
                ->whereEquals("email", "ayende@ayende.com"),
            "from index 'IndexName' where name = \$p0 and email = \$p1",
            ["p0" => "ayende", "p1" => "ayende@ayende.com"]
        );
    }

    public function testCanUnderstandOr(): void
    {
        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q
                ->whereEquals("name", "ayende")
                ->orElse()
                ->whereEquals("email", "ayende@ayende.com"),
            "from index 'IndexName' where name = \$p0 or email = \$p1",
            ["p0" => "ayende", "p1" => "ayende@ayende.com"]
        );
    }

    public function testCanUnderstandLessThanOrEqual(): void
    {
        $date = new DateTime("2010-05-15");

        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereLessThanOrEqual("birthday", $date),
            "from index 'IndexName' where birthday <= \$p0",
            ["p0" => $date]
        );
    }

    public function testCanUnderstandGreaterThanOrEqual(): void
    {
        $date = new DateTime("2010-05-15");

        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q->whereGreaterThanOrEqual("birthday", $date),
            "from index 'IndexName' where birthday >= \$p0",
            ["p0" => $date]
        );
    }

    public function testCanUnderstandProjectionOfSingleField(): void
    {
        $date = new DateTime("2010-05-15");

        $this->assertQuery(
            fn(DocumentQueryInterface $q) => $q
                ->whereGreaterThanOrEqual("birthday", $date)
                ->selectFields(IndexedUser::class, "name"),
            "from index 'IndexName' where birthday >= \$p0 select name",
            ["p0" => $date]
        );
    }
}
