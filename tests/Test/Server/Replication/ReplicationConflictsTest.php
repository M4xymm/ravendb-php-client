<?php

namespace tests\RavenDB\Test\Server\Replication;

use RavenDB\Documents\Commands\GetConflictsCommand;
use RavenDB\Documents\Commands\GetConflictsResult;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Operations\DeleteByQueryOperation;
use RavenDB\Documents\Operations\GetOngoingTaskInfoOperation;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use RavenDB\Documents\Operations\OngoingTasks\OngoingTaskType;
use RavenDB\Documents\Operations\PatchByQueryOperation;
use RavenDB\Documents\Operations\PatchOperation;
use RavenDB\Documents\Operations\PatchRequest;
use RavenDB\Documents\Operations\Replication\ExternalReplication;
use RavenDB\Documents\Operations\Replication\UpdateExternalReplicationOperation;
use RavenDB\Documents\Queries\Query;
use RavenDB\Exceptions\Documents\DocumentConflictException;
use RavenDB\ServerWide\ConflictSolver;
use RavenDB\ServerWide\DatabaseRecord;
use RavenDB\Utils\Stopwatch;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\ReplicationTestBase;

class ReplicationConflictsTest extends ReplicationTestBase
{
    private const string USERS_INDEX = "Users/ByName";

    protected function setUp(): void
    {
        parent::setUp();

        TestRunGuard::disableTestIfLicenseNotAvailable($this);
    }

    protected function customizeDbRecord(DatabaseRecord &$dbRecord): void
    {
        $conflictSolver = new ConflictSolver();
        $conflictSolver->setResolveToLatest(false);
        $dbRecord->setConflictSolverConfig($conflictSolver);
    }

    public function testConflictThenDataQueryWillReturn409AndConflictData(): void
    {
        [$store1, $store2] = $this->createConflictOnFooBar(true);
        try {
            $session = $store2->openSession();
            try {
                $exception = $this->assertThrowsConflict(fn() => $session->query(User::class, Query::index(self::USERS_INDEX))->toList());
                $this->assertEquals("foo/bar", $exception->getDocId());
            } finally {
                $session->close();
            }
        } finally {
            $store2->close();
            $store1->close();
        }
    }

    public function testConflictThenDeleteQueryWillReturn409AndConflictData(): void
    {
        [$store1, $store2] = $this->createConflictOnFooBar(true);
        try {
            $operation = $store2->operations()->sendAsync(new DeleteByQueryOperation("FROM INDEX '" . self::USERS_INDEX . "'"));

            $this->assertNotNull($this->assertThrowsConflict(fn() => $operation->waitForCompletion(15)));
        } finally {
            $store2->close();
            $store1->close();
        }
    }

    public function testConflictThenPatchingQueryWillReturn409AndConflictData(): void
    {
        [$store1, $store2] = $this->createConflictOnFooBar(true);
        try {
            $operation = $store2->operations()->sendAsync(new PatchByQueryOperation("FROM INDEX '" . self::USERS_INDEX . "' UPDATE { }"));

            $this->assertNotNull($this->assertThrowsConflict(fn() => $operation->waitForCompletion(15)));
        } finally {
            $store2->close();
            $store1->close();
        }
    }

    public function testConflictThenLoadByIdWillReturn409AndConflictData(): void
    {
        [$store1, $store2] = $this->createConflictOnFooBar(false);
        try {
            $session = $store2->openSession();
            try {
                $exception = $this->assertThrowsConflict(fn() => $session->load(User::class, "foo/bar"));
                $this->assertEquals("foo/bar", $exception->getDocId());
            } finally {
                $session->close();
            }
        } finally {
            $store2->close();
            $store1->close();
        }
    }

    public function testConflictThenPatchRequestWillReturn409AndConflictData(): void
    {
        [$store1, $store2] = $this->createConflictOnFooBar(false);
        try {
            $patch = new PatchRequest();
            $patch->setScript("this.x = 123");

            $exception = $this->assertThrowsConflict(fn() => $store2->operations()->send(new PatchOperation("foo/bar", null, $patch)));
            $this->assertEquals("foo/bar", $exception->getDocId());
        } finally {
            $store2->close();
            $store1->close();
        }
    }

    public function testShouldCreateConflictThenResolveIt(): void
    {
        $source = $this->getDocumentStore("t12_conflict_resolve_src");
        try {
            $destination = $this->getDocumentStore("t12_conflict_resolve_dst");
            try {
                $source->getRequestExecutor()->execute(new PutDocumentCommand("docs/1", null, ["Key" => "Value"]));
                $destination->getRequestExecutor()->execute(new PutDocumentCommand("docs/1", null, ["Key" => "Value2"]));

                $this->setupReplication($source, $destination);

                $source->getRequestExecutor()->execute(new PutDocumentCommand("marker\$docs/1", null, ["Key" => "Value"]));
                $this->assertNotNull($this->waitForDocumentToReplicate($destination, null, "marker\$docs/1", 15_000));

                $conflicts = $this->getConflicts($destination, "docs/1")->getResults();
                $this->assertCount(2, $conflicts);
                $this->assertNotEquals($conflicts[0]->getChangeVector(), $conflicts[1]->getChangeVector());

                $this->assertThrowsConflict(fn() => $destination->getRequestExecutor()->execute(GetDocumentsCommand::forSingleDocument("docs/1")));

                $resolution = $conflicts[0]->getDoc();
                $destination->getRequestExecutor()->execute(new PutDocumentCommand("docs/1", null, $resolution));

                $command = GetDocumentsCommand::forSingleDocument("docs/1");
                $destination->getRequestExecutor()->execute($command);

                $this->assertNotNull($resolution["Key"]);
                $this->assertEquals($resolution["Key"], $command->getResult()->getResults()[0]["Key"]);
            } finally {
                $destination->close();
            }
        } finally {
            $source->close();
        }
    }

    public function testLoadOfConflictedDocumentWithTombstoneShouldResultInError(): void
    {
        $storeA = $this->getDocumentStore("t12_conflict_tombstone_a");
        try {
            $storeB = $this->getDocumentStore("t12_conflict_tombstone_b");
            try {
                $this->storeUsers($storeA, ["users/1" => "foo", "users/2" => "bar-foo"]);

                $session = $storeA->openSession();
                try {
                    $session->delete("users/1");
                    $session->saveChanges();
                } finally {
                    $session->close();
                }

                $this->storeUsers($storeB, ["users/1" => "bar"]);

                $this->setupReplication($storeB, $storeA);
                $this->waitUntilHasConflict($storeA, "users/1");

                $this->assertLoadThrowsConflictButOtherDocumentLoads($storeA);
            } finally {
                $storeB->close();
            }
        } finally {
            $storeA->close();
        }
    }

    public function testLoadOfConflictedDocumentWithAnotherDocumentShouldResultInError(): void
    {
        $storeA = $this->getDocumentStore("t12_conflict_document_a");
        try {
            $storeB = $this->getDocumentStore("t12_conflict_document_b");
            try {
                $this->storeUsers($storeA, ["users/1" => "foo", "users/2" => "bar-foo"]);
                $this->storeUsers($storeB, ["users/1" => "bar"]);

                $this->setupReplication($storeB, $storeA);
                $this->waitUntilHasConflict($storeA, "users/1");

                $this->assertLoadThrowsConflictButOtherDocumentLoads($storeA);
            } finally {
                $storeB->close();
            }
        } finally {
            $storeA->close();
        }
    }

    public function testLoadOfSeveralConflictedDocumentShouldResultInError(): void
    {
        $storeA = $this->getDocumentStore("t12_conflict_several_a");
        try {
            $storeB = $this->getDocumentStore("t12_conflict_several_b");
            try {
                $storeC = $this->getDocumentStore("t12_conflict_several_c");
                try {
                    $this->storeUsers($storeA, ["users/1" => "foo"]);
                    $this->storeUsers($storeB, ["users/1" => "bar"]);
                    $this->storeUsers($storeC, ["users/1" => "foo-bar"]);

                    $this->setupReplication($storeB, $storeA);
                    $this->setupReplication($storeC, $storeA);
                    $this->waitUntilHasConflict($storeA, "users/1", 3);

                    $session = $storeA->openSession();
                    try {
                        $exception = $this->assertThrowsConflict(fn() => $session->load(User::class, "users/1"));
                        $this->assertEquals("users/1", $exception->getDocId());
                    } finally {
                        $session->close();
                    }
                } finally {
                    $storeC->close();
                }
            } finally {
                $storeB->close();
            }
        } finally {
            $storeA->close();
        }
    }

    public function testCanSetPinToNodeExternalReplication(): void
    {
        $store = $this->getDocumentStore("t12_pin_external_replication");
        try {
            $watcher = new ExternalReplication("t12_pin_target_" . uniqid(), "Connection");
            $watcher->setPinToMentorNode(true);
            $watcher->setName("MyExternalReplication");

            $result = $store->maintenance()->send(new UpdateExternalReplicationOperation($watcher));

            $task = $store->maintenance()->send(new GetOngoingTaskInfoOperation($result->getTaskId(), OngoingTaskType::replication()));
            $this->assertTrue($task->isPinToMentorNode());
        } finally {
            $store->close();
        }
    }

    /**
     * @return DocumentStoreInterface[]
     */
    private function createConflictOnFooBar(bool $withIndex): array
    {
        $store1 = $this->getDocumentStore("t12_conflict_foo1");
        $store2 = $this->getDocumentStore("t12_conflict_foo2");

        $this->storeUsers($store1, ["foo/bar" => "test"]);

        if ($withIndex) {
            $indexDefinition = new IndexDefinition();
            $indexDefinition->setName(self::USERS_INDEX);
            $indexDefinition->setMaps(["from u in docs.Users select new { u.name }"]);
            $store2->maintenance()->send(new PutIndexesOperation($indexDefinition));
        }

        $this->storeUsers($store2, ["foo/bar" => "test2"]);

        if ($withIndex) {
            $this->waitForIndexing($store2);
        }

        $this->setupReplication($store1, $store2);
        $this->waitUntilHasConflict($store2, "foo/bar");

        return [$store1, $store2];
    }

    private function storeUsers(DocumentStoreInterface $store, array $namesById): void
    {
        $session = $store->openSession();
        try {
            foreach ($namesById as $id => $name) {
                $user = new User();
                $user->setName($name);
                $session->store($user, $id);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function assertLoadThrowsConflictButOtherDocumentLoads(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $exception = $this->assertThrowsConflict(fn() => $session->load(User::class, "users/1"));
            $this->assertEquals("users/1", $exception->getDocId());

            $this->assertNotNull($session->load(User::class, "users/2"));
        } finally {
            $session->close();
        }
    }

    private function assertThrowsConflict(callable $action): DocumentConflictException
    {
        try {
            $action();
        } catch (DocumentConflictException $exception) {
            return $exception;
        }

        $this->fail("Expected " . DocumentConflictException::class);
    }

    private function waitUntilHasConflict(DocumentStoreInterface $store, string $id, int $count = 2): void
    {
        $stopwatch = Stopwatch::createStarted();
        while ($stopwatch->elapsedInMillis() < 15_000) {
            if (count($this->getConflicts($store, $id)->getResults() ?? []) >= $count) {
                return;
            }
            usleep(100_000);
        }

        $this->fail("Waited for " . $count . " conflicts on '" . $id . "' but they did not appear");
    }

    private function getConflicts(DocumentStoreInterface $store, string $id): GetConflictsResult
    {
        $command = new GetConflictsCommand($id);
        $store->getRequestExecutor()->execute($command);

        return $command->getResult();
    }
}
