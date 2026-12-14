<?php

namespace tests\RavenDB\Test\Client;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Operations\BulkOperationResult;
use RavenDB\Documents\Operations\DeleteByQueryOperation;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use RavenDB\Documents\Operations\PatchByQueryOperation;
use RavenDB\Documents\Operations\PatchCommand;
use RavenDB\Documents\Operations\PatchResult;
use RavenDB\Documents\Queries\IndexQuery;
use RavenDB\Documents\Session\QueryStatistics;
use Ramsey\Uuid\Uuid;
use RavenDB\Parameters;
use RavenDB\Type\Duration;
use RavenDB\Type\StringSet;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\Infrastructure\Entity\Post;
use tests\RavenDB\Infrastructure\Entity\PostArray;
use RavenDB\Exceptions\Documents\Patching\JavaScriptException;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Infrastructure\Entity\GeekPerson;
use tests\RavenDB\Infrastructure\Entity\User;
use RavenDB\Documents\Operations\PatchStatus;
use RavenDB\Documents\Operations\PatchRequest;
use RavenDB\Documents\Operations\PatchOperation;
use RavenDB\Documents\Session\IndexesWaitOptsBuilder;
use tests\RavenDB\Test\Client\Indexing\_IndexesFromClientTest\Users_ByName;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;

class PatchTest extends RemoteTestBase
{
    public function testCanPatchSingleDocument(): void
    {
        $store = $this->getDocumentStore();
        try {

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("RavenDB");

                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $patchOperation = new PatchOperation("users/1", null,
                    PatchRequest::forScript("this.name = \"Patched\""));
            /** @var PatchStatus $status */
            $status = $store->operations()->send($patchOperation);
            $this->assertTrue($status->isPatched());

            $session = $store->openSession();
            try {
                $loadedUser = $session->load(User::class, "users/1");

                $this->assertEquals("Patched", $loadedUser->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DoesNotPerformAssertions]
    public function testCanWaitForIndexAfterPatch(): void
    {
        $store = $this->getDocumentStore();
        try {
            (new Users_ByName())->execute($store);

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("RavenDB");

                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->waitForIndexesAfterSaveChanges(function(IndexesWaitOptsBuilder $x) {
                    $x->waitForIndexes("Users/ByName");
                });

                /** @var User $user */
                $user = $session->load(User::class, "users/1");
                $session->advanced()->patch($user, "name", "New Name");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanPatchManyDocuments(): void
    {
        $store = $this->getDocumentStore();
        try {

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("RavenDB");

                $session->store($user, "users/1");
                $session->saveChanges();

                $this->assertEquals(1, $session->query(User::class)->countLazily()->getValue());
                $this->assertEquals(1, $session->query(User::class)->longCountLazily()->getValue());
                $this->assertTrue($session->query(User::class)->any());
                $this->assertFalse($session->query(User::class)->whereEquals("name", "Missing")->any());
            } finally {
                $session->close();
            }

            $operation = new PatchByQueryOperation("from Users update {  this.name= \"Patched\"  }");

            $op = $store->operations()->sendAsync($operation);

            $op->waitForCompletion();

            $session = $store->openSession();
            try {
                $loadedUser = $session->load(User::class, "users/1");

                $this->assertEquals("Patched", $loadedUser->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testThrowsOnInvalidScript(): void
    {
        $store = $this->getDocumentStore();
        try {

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("RavenDB");

                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $operation = new PatchByQueryOperation("from Users update {  throw 5 }");

            $op = $store->operations()->sendAsync($operation);

            $this->expectException(JavaScriptException::class);
            $op->waitForCompletion();
        } finally {
            $store->close();
        }
    }

    public function testCanPushToEmptyArrayStoredBySessionAndBulkInsert(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $session->store(new GeekPerson(), "geeks/session");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $bulkInsert = $store->bulkInsert();
            try {
                $bulkInsert->store(new GeekPerson(), "geeks/bulk");
            } finally {
                $bulkInsert->close();
            }

            $store->operations()
                ->sendAsync(new PatchByQueryOperation("from GeekPeople update { this.favoritePrimes.push(7) }"))
                ->waitForCompletion();

            $session = $store->openSession();
            try {
                $this->assertEquals([7], $session->load(GeekPerson::class, "geeks/session")->getFavoritePrimes());
                $this->assertEquals([7], $session->load(GeekPerson::class, "geeks/bulk")->getFavoritePrimes());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanDoScriptedPatching(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->putDocument($store, "posts/1", ["Title" => "Post 1", "Comments" => []]);

            $store->operations()->send(new PatchOperation("posts/1", null,
                $this->patchRequest("this.Comments.push(args.comment1)", ["comment1" => ["Title" => "comment 1"]])));

            $comments = $this->getDocument($store, "posts/1")["Comments"];
            $this->assertCount(1, $comments);
            $this->assertEquals("comment 1", $comments[0]["Title"]);

            $this->putDocument($store, "posts/2", ["Title" => "Post 2", "AttachmentIds" => ["id1", "id2"]]);

            $store->operations()->send(new PatchOperation("posts/2", null,
                $this->patchRequest(
                    "this.AttachmentIds = this.AttachmentIds.filter(function (t) { return t != args.tagToRemove })",
                    ["tagToRemove" => "id2"]
                )));

            $this->assertEquals(["id1"], $this->getDocument($store, "posts/2")["AttachmentIds"]);

            $store->operations()->send(new PatchOperation("posts/1", null,
                PatchRequest::forScript(
                    "this.Comments = this.Comments.filter(function (c) { return c.Title !== 'comment 1' });"
                )));

            $this->assertCount(0, $this->getDocument($store, "posts/1")["Comments"]);

            $this->putDocument($store, "posts/3", [
                "Title" => "Post 3",
                "Comments" => [
                    ["Title" => "Comment 1", "Desc" => "Some post without searched phrase inside."],
                    ["Title" => "Comment 2", "Desc" => "Some post with Raven phrase inside."],
                ],
            ]);

            $store->operations()->send(new PatchOperation("posts/3", null, PatchRequest::forScript(
                "this.Comments.map(function(comment) {
                    if (comment.Desc.indexOf(\"Raven\") != -1) {
                        comment.Title = \"[Raven] \" + comment.Title;
                    }
                    return comment;
                });")));

            $comments = $this->getDocument($store, "posts/3")["Comments"];
            $this->assertCount(2, $comments);
            $this->assertEquals("Comment 1", $comments[0]["Title"]);
            $this->assertEquals("[Raven] Comment 2", $comments[1]["Title"]);

            $this->putDocument($store, "posts/4", ["Title" => "Post 4", "AttachmentIds" => ["posts/5"]]);
            $this->putDocument($store, "posts/5", ["Title" => "Post 5"]);

            $store->operations()->send(new PatchOperation("posts/4", null,
                PatchRequest::forScript("var loaded = load(this.AttachmentIds[0]); this.Title = loaded.Title;")));

            $this->assertEquals("Post 5", $this->getDocument($store, "posts/4")["Title"]);

            $result = $this->executePatchCommand($store, "posts/4",
                "var loaded = load(this.AttachmentIds[0]); this.Title = loaded.Title; output(this.Title);",
                returnDebugInformation: true);

            $this->assertEquals("Post 5", $result->getDebug()["Info"][0]);

            $store->operations()->send(new PatchOperation("posts/3", null,
                PatchRequest::forScript("put('posts/4', { 'Title' : 'new title' });")));

            $this->assertEquals("new title", $this->getDocument($store, "posts/4")["Title"]);
        } finally {
            $store->close();
        }
    }

    public function testCanGenerateDynamicIdsOnPutDocument(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $post = new Post();
            $post->setTitle("Post 1");
            $post->setComments(new PostArray());

            $session = $store->openSession();
            try {
                $session->store($post, "posts/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $result = $this->executePatchCommand($store, "posts/1",
                "var postId = put('posts/', { 'Title' : 'unknown post id' }); this.title = postId; output(postId);",
                returnDebugInformation: true);

            $postId = $result->getDebug()["Info"][0];
            $this->assertEquals($postId, $this->loadPostTitle($store, "posts/1"));

            $result = $this->executePatchCommand($store, "posts/1",
                "var postId = put(null, { 'Title' : 'unknown post id' }); this.title = postId; output(postId);",
                returnDebugInformation: true);

            $postId = $result->getDebug()["Info"][0];
            $this->assertEquals($postId, $this->loadPostTitle($store, "posts/1"));
            $this->assertTrue(Uuid::isValid($postId));
        } finally {
            $store->close();
        }
    }

    public function testCanTestPatches(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $post = new Post();
            $post->setTitle("Post 1");
            $post->setComments(new PostArray());

            $session = $store->openSession();
            try {
                $session->store($post);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $result = $this->executePatchCommand($store, "posts/1-A", "this.title = 'abcd'", test: true);

            $this->assertEquals("abcd", $result->getModifiedDocument()["title"]);
            $this->assertEquals("Post 1", $this->loadPostTitle($store, "posts/1-A"));

            $result = $this->executePatchCommand($store, "posts/1-A",
                "var postId = put('posts/', { 'Title' : 'unknown post id' }); this.title = postId; output(postId);",
                test: true);

            $postId = $result->getDebug()["Info"][0];

            $session = $store->openSession();
            try {
                $this->assertNull($session->load(Post::class, $postId));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanSuccessfullyPatchInBatches(): void
    {
        $count = 512;

        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < $count; $i++) {
                    $user = new User();
                    $user->setAge($i);
                    $session->store($user, "users/" . $i);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            for ($i = 0; $i < $count; $i++) {
                $status = $store->operations()->send(new PatchOperation("users/" . $i, null,
                    PatchRequest::forScript("this.name='Users-" . $i . "';")));
                $this->assertEquals(PatchStatus::patched(), $status);
            }

            $session = $store->openSession();
            try {
                $session->advanced()->setMaxNumberOfRequestsPerSession($count + 2);
                for ($i = 0; $i < $count; $i++) {
                    $this->assertEquals("Users-" . $i, $session->load(User::class, "users/" . $i)->getName());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanDeleteAndUpdateDocumentByIndex(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $index = new IndexDefinition();
            $index->setName("MyIndex");
            $maps = new StringSet();
            $maps->append("from doc in docs.Items select new { doc.Name }");
            $index->setMaps($maps);
            $store->maintenance()->send(new PutIndexesOperation($index));

            $this->putDocument($store, "items/1", ["Name" => "testname"], "Items");

            $this->waitForIndexing($store);

            $store->operations()
                ->sendAsync(new PatchByQueryOperation(
                    new IndexQuery("FROM INDEX 'MyIndex' UPDATE { this.NewName = 'NewValue'; } ")
                ))
                ->waitForCompletion(Duration::ofSeconds(15));

            $this->assertEquals("NewValue", $this->getDocument($store, "items/1")["NewName"]);

            $this->waitForIndexing($store);

            $store->operations()
                ->sendAsync(new DeleteByQueryOperation(new IndexQuery("FROM INDEX 'MyIndex'")))
                ->waitForCompletion(Duration::ofSeconds(15));

            $command = GetDocumentsCommand::withStartAndPageSize(0, 25);
            $store->getRequestExecutor()->execute($command);
            $this->assertCount(0, $command->getResult()->getResults());
        } finally {
            $store->close();
        }
    }

    public function testPatchingWithParametersShouldWork(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("The Wall");
                $session->store($company, "companies/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $query = new IndexQuery("from Companies update { this.name = args.name }");
            $query->setQueryParameters(new Parameters(["name" => "Jon"]));

            $store->operations()
                ->sendAsync(new PatchByQueryOperation($query))
                ->waitForCompletion(Duration::ofSeconds(15));

            $session = $store->openSession();
            try {
                $this->assertEquals("Jon", $session->load(Company::class, "companies/1")->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testAwaitAsyncPatchByIndexShouldWork(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $stats = new QueryStatistics();
            $session = $store->openSession();
            try {
                $session->query(User::class)
                    ->statistics($stats)
                    ->whereEquals("name", "John")
                    ->toList();
            } finally {
                $session->close();
            }

            $lastUserId = null;
            $bulkInsert = $store->bulkInsert();
            try {
                for ($i = 0; $i < 10000; $i++) {
                    $user = new User();
                    $user->setName("First #" . $i);
                    $user->setLastName("Last #" . $i);
                    $lastUserId = "users/" . $i;
                    $bulkInsert->store($user, $lastUserId);
                }
            } finally {
                $bulkInsert->close();
            }

            $this->waitForIndexing($store, null, Duration::ofMinutes(5));

            $store->operations()
                ->sendAsync(new PatchByQueryOperation(new IndexQuery("FROM INDEX '" . $stats->getIndexName() . "'"
                    . " UPDATE { this.addressId = this.name + ' ' + this.lastName; }")))
                ->waitForCompletion(Duration::ofSeconds(60));

            $session = $store->openSession();
            try {
                $this->assertNotNull($session->load(User::class, $lastUserId)->getAddressId());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanPerformPatchByQueryOperation(): void
    {
        $numberOfCompanies = 100;

        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < $numberOfCompanies; $i++) {
                    $company = new Company();
                    $company->setName("C_" . $i);
                    $session->store($company, "companies/" . $i);
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            /** @var BulkOperationResult $result */
            $result = $store->operations()
                ->sendAsync(new PatchByQueryOperation("from Companies update { this.name = this.name + '_Patched'; }"))
                ->waitForCompletion(Duration::ofMinutes(1));

            $this->assertEquals($numberOfCompanies, $result->getTotal());

            $session = $store->openSession();
            try {
                $session->advanced()->setMaxNumberOfRequestsPerSession($numberOfCompanies + 1);
                for ($i = 0; $i < $numberOfCompanies; $i++) {
                    $company = $session->load(Company::class, "companies/" . $i);
                    $this->assertNotNull($company);
                    $this->assertStringContainsString("_Patched", $company->getName());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function patchRequest(string $script, array $values): PatchRequest
    {
        $request = PatchRequest::forScript($script);
        $request->setValues($values);
        return $request;
    }

    private function putDocument(
        DocumentStoreInterface $store,
        string $id,
        array $document,
        ?string $collection = null
    ): void
    {
        if ($collection !== null) {
            $document["@metadata"] = ["@collection" => $collection];
        }
        $store->getRequestExecutor()->execute(new PutDocumentCommand($id, null, $document));
    }

    private function getDocument(DocumentStoreInterface $store, string $id): array
    {
        $command = GetDocumentsCommand::forSingleDocument($id);
        $store->getRequestExecutor()->execute($command);
        return $command->getResult()->getResults()[0];
    }

    private function executePatchCommand(
        DocumentStoreInterface $store,
        string $id,
        string $script,
        bool $returnDebugInformation = false,
        bool $test = false
    ): PatchResult {
        $command = new PatchCommand($store->getConventions(), $id, null, PatchRequest::forScript($script), null,
            false, $returnDebugInformation, $test);
        $store->getRequestExecutor()->execute($command);
        return $command->getResult();
    }

    private function loadPostTitle(DocumentStoreInterface $store, string $id): ?string
    {
        $session = $store->openSession();
        try {
            return $session->load(Post::class, $id)->getTitle();
        } finally {
            $session->close();
        }
    }
}
