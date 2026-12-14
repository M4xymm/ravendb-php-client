<?php

namespace tests\RavenDB\Test\Client\Revisions\_CanQueryAndIncludeRevisionsTest;

use DateTime;
use DateTimeZone;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\Revisions\ConfigureRevisionsOperation;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\Loaders\IncludeBuilderInterface;
use tests\RavenDB\RemoteTestBase;

class CanQueryAndIncludeRevisionsTest extends RemoteTestBase
{
    private const ID = 'users/rhino';

    public function testLoadIncludeBuilderIncludeRevisionByChangeVector(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);
            $this->storeUser($store);
            $changeVector = $this->patchChangeVectorWithFirstRevision($store);

            $session = $store->openSession();
            try {
                $session->load(User::class, self::ID, function (IncludeBuilderInterface $builder) {
                    $builder->includeRevisions('changeVector');
                });
                $revision = $session->advanced()->revisions()->get(User::class, $changeVector);

                $this->assertNotNull($revision);
                $this->assertNull($revision->getFirstRevision());
                $this->assertNull($revision->getSecondRevision());
                $this->assertNull($revision->getChangeVectors());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadIncludeBuilderIncludeRevisionByChangeVectors(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);
            $this->storeUser($store);
            $changeVectors = $this->createRevisionChain($store, true, true);

            $session = $store->openSession();
            try {
                $session->load(User::class, self::ID, function (IncludeBuilderInterface $builder) {
                    $builder->includeRevisions('changeVectors');
                });

                $this->assertRevisionChain($session, $changeVectors);
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadIncludeBuilderIncludeRevisionsByPropertyChangeVectorAndChangeVectors(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);
            $this->storeUser($store);
            $changeVectors = $this->createRevisionChain($store, false, true);

            $session = $store->openSession();
            try {
                $session->load(User::class, self::ID, function (IncludeBuilderInterface $builder) {
                    $builder
                        ->includeRevisions('changeVectors')
                        ->includeRevisions('firstRevision')
                        ->includeRevisions('secondRevision');
                });

                $singleRevisions = $this->assertRevisionChain($session, $changeVectors);
                $revisions = $session->advanced()->revisions()->get(User::class, $changeVectors);

                $this->assertCount(3, $revisions);
                foreach ($changeVectors as $i => $changeVector) {
                    $this->assertArrayHasKey($changeVector, $revisions);
                    $this->assertEquals($singleRevisions[$i]->getFirstRevision(), $revisions[$changeVector]->getFirstRevision());
                    $this->assertEquals($singleRevisions[$i]->getSecondRevision(), $revisions[$changeVector]->getSecondRevision());
                    $this->assertEquals($singleRevisions[$i]->getChangeVectors(), $revisions[$changeVector]->getChangeVectors());
                }

                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLoadIncludeBuilderIncludeRevisionByDateTimeVerifyUtc(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName('Omer');
                $session->store($user, self::ID);
                $session->saveChanges();

                $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
                $this->assertCount(1, $metadatas);
                $changeVector = $metadatas[0]->get(DocumentsMetadata::CHANGE_VECTOR);
                $session->advanced()->patch(self::ID, 'changeVector', $changeVector);
                $session->advanced()->patch(self::ID, 'changeVectors', [$changeVector]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $dateTime = new DateTime('now', new DateTimeZone('America/New_York'));

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, self::ID, function (IncludeBuilderInterface $builder) use ($dateTime) {
                    $builder
                        ->includeRevisionsBefore($dateTime)
                        ->includeRevisions('changeVector')
                        ->includeRevisions('changeVectors');
                });

                $revision = $session->advanced()->revisions()->get(User::class, $changeVector);
                $revisionBefore = $session->advanced()->revisions()->getBeforeDate(
                    User::class,
                    self::ID,
                    (clone $dateTime)->setTimezone(new DateTimeZone('UTC'))
                );

                $this->assertNotNull($user);
                $this->assertNull($user->getFirstRevision());
                $this->assertNull($user->getSecondRevision());
                $this->assertNotNull($user->getChangeVectors());
                $this->assertNotNull($user->getName());

                $this->assertNotNull($revision);
                $this->assertNull($revision->getFirstRevision());
                $this->assertNull($revision->getSecondRevision());
                $this->assertNull($revision->getChangeVectors());
                $this->assertNotNull($revision->getName());

                $this->assertNotNull($revisionBefore);
                $this->assertNull($revisionBefore->getFirstRevision());
                $this->assertNull($revisionBefore->getSecondRevision());
                $this->assertNotNull($revisionBefore->getChangeVectors());
                $this->assertNotNull($revisionBefore->getName());

                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testQueryRawQueryChangeVectorInsidePropertyWithIndex(): void
    {
        $this->assertRawQueryIncludesChangeVectorRevision(
            "from Users where name = 'Omer' include revisions(\$p0)",
            ['p0' => 'changeVector']
        );
    }

    public function testQueryRawQueryIncludeRevisionsWithoutAlias(): void
    {
        $this->assertRawQueryIncludesChangeVectorRevision(
            'from Users include revisions($p0)',
            ['p0' => 'changeVector']
        );
    }

    public function testQueryRawQueryIncludeRevisionsJintIndexQuery(): void
    {
        $this->assertRawQueryIncludesChangeVectorRevision(self::jintIncludeChangeVectorQuery('where name != null'));
    }

    public function testQueryRawQueryIncludeRevisionsJintStaticIndexQuery(): void
    {
        $this->assertRawQueryIncludesChangeVectorRevision(self::jintIncludeChangeVectorQuery('where name != null'), [], true);
    }

    public function testQueryRawQueryIncludeRevisionsJint(): void
    {
        $this->assertRawQueryIncludesChangeVectorRevision(self::jintIncludeChangeVectorQuery("where id(u) = '" . self::ID . "'"));
    }

    public function testQueryRawQueryGetRevisionBeforeDateTime(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);
            $changeVector = $this->storeUserAndGetChangeVector($store);

            $session = $store->openSession();
            try {
                $users = $session->advanced()
                    ->rawQuery(User::class, 'from Users include revisions($p0)')
                    ->addParameter('p0', new DateTime())
                    ->waitForNonStaleResults()
                    ->toList();

                $revision = $session->advanced()->revisions()->get(User::class, $changeVector);

                $this->assertCount(1, $users);
                $this->assertNotNull($users[0]->getName());
                $this->assertNotNull($revision);
                $this->assertNotNull($revision->getName());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testQueryRawQueryIncludeRevisionsBeforeDateTimeJint(): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            $this->setupUsersRevisions($store);
            $this->storeUser($store);
            $this->patchChangeVectorWithFirstRevision($store);

            $before = new DateTime('now', new DateTimeZone('UTC'));
            $beforeAsText = $before->format('Y-m-d\TH:i:s.u0\Z');

            $session = $store->openSession();
            try {
                $users = $session->advanced()
                    ->rawQuery(User::class, "
declare function Foo(i) {
    includes.revisions('$beforeAsText')
    return i;
}
from Users as u
where id(u) = '" . self::ID . "'
select Foo(u)")
                    ->waitForNonStaleResults()
                    ->toList();

                $revision = $session->advanced()->revisions()->getBeforeDate(User::class, self::ID, $before);

                $this->assertCount(1, $users);
                $this->assertNotNull($users[0]->getName());
                $this->assertNotNull($revision);
                $this->assertNotNull($revision->getName());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testQueryRawQueryIncludeRevisionsArrayJint(): void
    {
        $this->assertRawQueryIncludesRevisionChain("
declare function Foo(i) {
    includes.revisions(i.firstRevision, i.secondRevision, i.thirdRevision)
    return i;
}
from Index 'NameIndex' as u
where u.Name = 'Rhino'
select Foo(u)", [], true);
    }

    public function testQueryRawQueryWithParametersIncludeRevisionsArray(): void
    {
        $this->assertRawQueryIncludesRevisionChain('from Users include revisions($p0, $p1, $p2)', [
            'p0' => 'firstRevision',
            'p1' => 'secondRevision',
            'p2' => 'thirdRevision',
        ]);
    }

    public function testQueryRawQueryWithParametersIncludeRevisionsArraySecondOption(): void
    {
        $this->assertRawQueryIncludesRevisionChain('from Users include revisions(firstRevision, secondRevision, thirdRevision)');
    }

    private static function jintIncludeChangeVectorQuery(string $where): string
    {
        return "
declare function Foo(i) {
    includes.revisions(i.changeVector)
    return i;
}
from Users as u
$where
select Foo(u)";
    }

    private function assertRawQueryIncludesChangeVectorRevision(string $query, array $parameters = [], bool $withNameIndex = false): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            if ($withNameIndex) {
                $this->executeNameIndex($store);
            }
            $this->setupUsersRevisions($store);
            $this->storeUser($store);
            $changeVector = $this->patchChangeVectorWithFirstRevision($store);

            $session = $store->openSession();
            try {
                $users = $this->rawQuery($session, $query, $parameters);
                $revision = $session->advanced()->revisions()->get(User::class, $changeVector);

                $this->assertCount(1, $users);
                $this->assertNotNull($users[0]->getName());
                $this->assertNotNull($revision);
                $this->assertNotNull($revision->getName());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function assertRawQueryIncludesRevisionChain(string $query, array $parameters = [], bool $withNameIndex = false): void
    {
        $store = $this->getDocumentStore('include_revisions');
        try {
            if ($withNameIndex) {
                $this->executeNameIndex($store);
            }
            $this->setupUsersRevisions($store);
            $this->storeUser($store, 'Rhino');
            $changeVectors = $this->createRevisionChain($store, true, false);

            $session = $store->openSession();
            try {
                $this->rawQuery($session, $query, $parameters);

                $this->assertRevisionChain($session, $changeVectors);
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function rawQuery(DocumentSessionInterface $session, string $query, array $parameters): array
    {
        $rawQuery = $session->advanced()->rawQuery(User::class, $query);
        foreach ($parameters as $name => $value) {
            $rawQuery->addParameter($name, $value);
        }

        return $rawQuery->waitForNonStaleResults()->toList();
    }

    private function executeNameIndex(DocumentStoreInterface $store): void
    {
        (new NameIndex())->execute($store);
        $this->waitForIndexing($store);
    }

    private function setupUsersRevisions(DocumentStoreInterface $store): void
    {
        $configuration = new RevisionsConfiguration();
        $configuration->setCollections([
            $store->getConventions()->getCollectionNameForClass(User::class) => new RevisionsCollectionConfiguration(),
        ]);

        $store->maintenance()->send(new ConfigureRevisionsOperation($configuration));
    }

    private function storeUser(DocumentStoreInterface $store, string $name = 'Omer'): void
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->setName($name);
            $session->store($user, self::ID);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function storeUserAndGetChangeVector(DocumentStoreInterface $store): string
    {
        $this->storeUser($store);

        $session = $store->openSession();
        try {
            $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
            $this->assertCount(1, $metadatas);

            return $metadatas[0]->get(DocumentsMetadata::CHANGE_VECTOR);
        } finally {
            $session->close();
        }
    }

    private function patchChangeVectorWithFirstRevision(DocumentStoreInterface $store): string
    {
        $session = $store->openSession();
        try {
            $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
            $this->assertCount(1, $metadatas);

            $changeVector = $metadatas[0]->get(DocumentsMetadata::CHANGE_VECTOR);
            $session->advanced()->patch(self::ID, 'changeVector', $changeVector);
            $session->saveChanges();

            return $changeVector;
        } finally {
            $session->close();
        }
    }

    private function createRevisionChain(DocumentStoreInterface $store, bool $patchThirdRevision, bool $patchChangeVectors): array
    {
        $session = $store->openSession();
        try {
            $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
            $this->assertCount(1, $metadatas);

            $changeVectors = [];
            foreach (['firstRevision', 'secondRevision'] as $i => $path) {
                if ($i > 0) {
                    $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
                }
                $changeVectors[] = $metadatas[0]->get(DocumentsMetadata::CHANGE_VECTOR);
                $session->advanced()->patch(self::ID, $path, end($changeVectors));
                $session->saveChanges();
            }

            $metadatas = $session->advanced()->revisions()->getMetadataFor(self::ID);
            $changeVectors[] = $metadatas[0]->get(DocumentsMetadata::CHANGE_VECTOR);

            if ($patchThirdRevision) {
                $session->advanced()->patch(self::ID, 'thirdRevision', end($changeVectors));
            }
            if ($patchChangeVectors) {
                $session->advanced()->patch(self::ID, 'changeVectors', $changeVectors);
            }
            $session->saveChanges();

            return $changeVectors;
        } finally {
            $session->close();
        }
    }

    private function assertRevisionChain(DocumentSessionInterface $session, array $changeVectors): array
    {
        $revisions = array_map(
            fn(string $changeVector) => $session->advanced()->revisions()->get(User::class, $changeVector),
            $changeVectors
        );

        foreach ($revisions as $i => $revision) {
            $this->assertNotNull($revision);
            $this->assertSame($i < 1, $revision->getFirstRevision() === null);
            $this->assertSame($i < 2, $revision->getSecondRevision() === null);
            $this->assertNull($revision->getChangeVectors());
        }

        return $revisions;
    }
}
