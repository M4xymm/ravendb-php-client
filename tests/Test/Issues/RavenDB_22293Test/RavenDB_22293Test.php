<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22293Test;

use Closure;
use RavenDB\Documents\Commands\Batches\CommandType;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\Conventions\SessionPatchBehavior;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use RavenDB\Documents\Session\InMemoryDocumentSessionOperations;
use RavenDB\Documents\Session\JavaScriptArray;
use RavenDB\Documents\Session\JavaScriptMap;
use RavenDB\Documents\Session\OptimisticConcurrencyMode;
use RavenDB\Exceptions\RavenException;
use tests\RavenDB\Infrastructure\Entity\Address;
use tests\RavenDB\RemoteTestBase;

class RavenDB_22293Test extends RemoteTestBase
{
    private const ID = "users/1";

    private ?SessionPatchBehavior $patchBehavior = null;

    protected function customizeStore(DocumentStore &$store): void
    {
        if ($this->patchBehavior !== null) {
            $store->getConventions()->setSessionPatchBehavior($this->patchBehavior);
        }
    }

    public function testPatchSimplePropertyUsesConfiguredBehaviorWithJsonPatch(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JsonPatch);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "name", "Updated");
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(25, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchSimplePropertyUsesConfiguredBehaviorWithJavaScript(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "name", "Updated");
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(25, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayAddUsesConfiguredBehaviorWithJsonPatch(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JsonPatch);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->add("c");
                });
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "b", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayAddUsesConfiguredBehaviorWithJavaScript(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->add("c");
                });
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "b", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayRemoveAtUsesConfiguredBehaviorWithJsonPatch(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JsonPatch);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b", "c"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->removeAt(1);
                });
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayRemoveAtUsesConfiguredBehaviorWithJavaScript(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b", "c"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->removeAt(1);
                });
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchDictionaryAddUsesConfiguredBehaviorWithJsonPatch(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JsonPatch);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->put("lang", "en");
                });
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["theme" => "light", "lang" => "en"], $user->getSettings());
        } finally {
            $store->close();
        }
    }

    public function testPatchDictionaryAddUsesConfiguredBehaviorWithJavaScript(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->put("lang", "en");
                });
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["theme" => "light", "lang" => "en"], $user->getSettings());
        } finally {
            $store->close();
        }
    }

    public function testPatchDictionaryRemoveUsesConfiguredBehaviorWithJsonPatch(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JsonPatch);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light", "lang" => "en"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->remove("lang");
                });
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["theme" => "light"], $user->getSettings());
        } finally {
            $store->close();
        }
    }

    public function testPatchDictionaryRemoveUsesConfiguredBehaviorWithJavaScript(): void
    {
        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light", "lang" => "en"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->remove("lang");
                });
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["theme" => "light"], $user->getSettings());
        } finally {
            $store->close();
        }
    }

    public function testPatchNestedPropertyUsesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $address = new Address();
                $address->setCity("OldCity");
                $address->setCountry("US");
                $user->setName("Test");
                $user->setAddress($address);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "address.city", "NewCity");
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("NewCity", $user->getAddress()->getCity());
            $this->assertEquals("US", $user->getAddress()->getCountry());
        } finally {
            $store->close();
        }
    }

    public function testPatchNullValueUsesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "name", null);
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertNull($user->getName());
        } finally {
            $store->close();
        }
    }

    public function testPatchIntegerValueUsesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "age", 30);
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchMultiplePropertiesMergesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "name", "Updated");
                $session->advanced()->patch(self::ID, "age", 30);
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertEquals(1, $session->getDeferredCommandsCount());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayAddMultipleUsesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->add("b", "c");
                });
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "b", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchAfterIncrementFallsBackToJavaScript(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->increment(self::ID, "age", 5);
                $session->advanced()->patch(self::ID, "name", "Updated");
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchThenIncrementKeepsBothCommands(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "name", "Updated");
                $session->advanced()->increment(self::ID, "age", 5);
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertEquals(2, $session->getDeferredCommandsCount());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testIncrementStaysAsJavaScript(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setAge(10);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->increment(self::ID, "age", 5);
                $this->assertDeferredCommand($session, CommandType::patch());
                $this->assertDeferredCommand($session, CommandType::jsonPatch(), false);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(15, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchArrayElementByIndexReplacesInPlace(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b", "c"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "tags[1]", "B");
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["a", "B", "c"], $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testPatchTrackedEntityUpdatesAfterSaveChanges(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
            });

            $session = $store->openSession();
            try {
                $user = $session->load(UserWithTags::class, self::ID);
                $session->advanced()->patch($user, "name", "Updated");

                $this->assertDeferredCommand($session, CommandType::jsonPatch());

                $changeVector = $session->advanced()->getChangeVectorFor($user);

                $session->saveChanges();

                $this->assertEquals("Updated", $user->getName());
                $this->assertNotEquals($changeVector, $session->advanced()->getChangeVectorFor($user));

                $user->setAge(30);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchEntityOverloadUsesJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
            });

            $session = $store->openSession();
            try {
                $user = $session->load(UserWithTags::class, self::ID);
                $session->advanced()->patch($user, "name", "Updated");

                $this->assertDeferredCommand($session, CommandType::jsonPatch());

                $session->saveChanges();

                $this->assertEquals("Updated", $user->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testPatchWithOptimisticConcurrencyDoesNotSendChangeVectorJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->setOptimisticConcurrencyMode(OptimisticConcurrencyMode::writes());

                $user = $session->load(UserWithTags::class, self::ID);

                $otherSession = $store->openSession();
                try {
                    $otherUser = $otherSession->load(UserWithTags::class, self::ID);
                    $otherUser->setAge(99);
                    $otherSession->saveChanges();
                } finally {
                    $otherSession->close();
                }

                $session->advanced()->patch($user, "name", "Updated");

                $this->assertDeferredCommand($session, CommandType::jsonPatch());

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Updated", $user->getName());
        } finally {
            $store->close();
        }
    }

    public function testPatchWithOptimisticConcurrencyDoesNotSendChangeVectorJavaScript(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Original");
                $user->setAge(25);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->setOptimisticConcurrencyMode(OptimisticConcurrencyMode::writes());

                $user = $session->load(UserWithTags::class, self::ID);

                $otherSession = $store->openSession();
                try {
                    $otherUser = $otherSession->load(UserWithTags::class, self::ID);
                    $otherUser->setAge(99);
                    $otherSession->saveChanges();
                } finally {
                    $otherSession->close();
                }

                $session->advanced()->increment($user, "age", 1);

                $this->assertDeferredCommand($session, CommandType::patch());

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(100, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testPatchAbsentPropertyCreatesPropertyViaJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand(self::ID, null, [
                "name" => "Test",
                "@metadata" => ["@collection" => "UserWithTags"],
            ]));

            $session = $store->openSession();
            try {
                $session->advanced()->patch(self::ID, "age", 30);
                $this->assertDeferredCommand($session, CommandType::jsonPatch());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals("Test", $user->getName());
            $this->assertEquals(30, $user->getAge());
        } finally {
            $store->close();
        }
    }

    public function testSessionPatchBehaviorDefaultsToJsonPatch(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->assertEquals(SessionPatchBehavior::JsonPatch, $store->getConventions()->getSessionPatchBehavior());
        } finally {
            $store->close();
        }
    }

    public function testSessionPatchBehaviorArrayRemoveAtOutOfRangeThrowsUnderJsonPatchNoOpUnderJavaScript(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b", "c"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->removeAt(10);
                });
                try {
                    $session->saveChanges();
                    $this->fail("Expected the JSON patch to fail");
                } catch (RavenException) {
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }

        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setTags(["a", "b", "c"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchArray(self::ID, "tags", function (JavaScriptArray $tags) {
                    $tags->removeAt(10);
                });
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertCount(3, $user->getTags());
        } finally {
            $store->close();
        }
    }

    public function testSessionPatchBehaviorDictionaryRemoveAbsentKeyThrowsUnderJsonPatchNoOpUnderJavaScript(): void
    {
        $store = $this->getDocumentStore("patching");
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->remove("missing");
                });
                try {
                    $session->saveChanges();
                    $this->fail("Expected the JSON patch to fail");
                } catch (RavenException) {
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }

        $store = $this->getPatchStore(SessionPatchBehavior::JavaScript);
        try {
            $this->storeUser($store, function (UserWithTags $user) {
                $user->setName("Test");
                $user->setSettings(["theme" => "light"]);
            });

            $session = $store->openSession();
            try {
                $session->advanced()->patchObject(self::ID, "settings", function (JavaScriptMap $settings) {
                    $settings->remove("missing");
                });
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $user = $this->loadUser($store);
            $this->assertEquals(["theme" => "light"], $user->getSettings());
        } finally {
            $store->close();
        }
    }

    private function getPatchStore(SessionPatchBehavior $behavior): DocumentStoreInterface
    {
        $this->patchBehavior = $behavior;
        try {
            return $this->getDocumentStore("patching");
        } finally {
            $this->patchBehavior = null;
        }
    }

    private function storeUser(DocumentStoreInterface $store, Closure $initialize): void
    {
        $user = new UserWithTags();
        $initialize($user);

        $session = $store->openSession();
        try {
            $session->store($user, self::ID);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private function loadUser(DocumentStoreInterface $store): UserWithTags
    {
        $session = $store->openSession();
        try {
            return $session->load(UserWithTags::class, self::ID);
        } finally {
            $session->close();
        }
    }

    private function assertDeferredCommand(
        DocumentSessionInterface $session,
        CommandType $type,
        bool $exists = true
    ): void
    {
        /** @var InMemoryDocumentSessionOperations $session */
        $this->assertEquals($exists, $session->deferredCommandsMap->hasKeyWith(self::ID, $type, null));
    }
}
