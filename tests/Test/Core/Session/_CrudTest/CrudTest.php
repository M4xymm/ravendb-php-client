<?php

namespace tests\RavenDB\Test\Core\Session\_CrudTest;

use Closure;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\DocumentStore;
use RavenDB\Exceptions\Documents\Session\NonUniqueObjectException;
use RavenDB\Exceptions\IllegalStateException;
use stdClass;
use tests\RavenDB\Infrastructure\Entity\Address;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class CrudTest extends RemoteTestBase
{
    private ?Closure $customizeConventions = null;

    protected function customizeStore(DocumentStore &$store): void
    {
        if ($this->customizeConventions !== null) {
            ($this->customizeConventions)($store->getConventions());
        }
    }

    public function testDeletingEntityThatIsNotTrackedShouldThrow(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $this->expectException(IllegalStateException::class);
                $this->expectExceptionMessage(User::class . " is not associated with the session, cannot delete unknown entity instance");

                $session->delete(new User());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testDeletingEntityByIdThatIsNotTrackedShouldThrow(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $user1 = new User();
                $user1->setId("users/1");
                $user1->setName("John");
                $session->store($user1);

                $user2 = new User();
                $user2->setId("users/2");
                $user2->setName("Jonathan");
                $session->store($user2);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->delete("users/1");
                $session->delete("users/2");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertNull($session->load(User::class, "users/1"));
                $this->assertNull($session->load(User::class, "users/2"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testStoringDocumentWithTheSameIdInTheSameSessionShouldThrow(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setId("users/1");
                $user->setName("User1");

                $session->store($user);
                $session->saveChanges();

                $user = new User();
                $user->setId("users/1");
                $user->setName("User2");

                $this->expectException(NonUniqueObjectException::class);
                $this->expectExceptionMessage("Attempted to associate a different object with id 'users/1'.");

                $session->store($user);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testStoreDynamicWhenProvideDelegateForDynamicCollectionAndTypeShouldUseIt(): void
    {
        $customCollection = "CustomCollection";
        $customType = "CustomType";
        $this->customizeConventions = function (DocumentConventions $conventions) use ($customCollection, $customType) {
            $conventions->setAddIdFieldToDynamicObjects(false);
            $conventions->setFindCollectionNameForDynamic(fn($entity) => $customCollection);
            $conventions->setFindPhpClassNameForDynamic(fn($entity) => $customType);
        };

        $store = $this->getDocumentStore("session_core");
        try {
            $o = json_decode('{"heading": "Hello, world ⭐️"}');
            $session = $store->openSession();
            try {
                $session->store($o, "o/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(stdClass::class, "o/1");
                $metadata = $session->advanced()->getMetadataFor($d);
                $this->assertEquals($customCollection, $metadata->get(DocumentsMetadata::COLLECTION));
                $this->assertEquals($customType, $metadata->get(DocumentsMetadata::RAVEN_PHP_TYPE));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanDelete(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $entity1 = new User();
                $entity1->setName("Andy A");
                $entity2 = new User();
                $entity2->setName("Andy B");
                $entity3 = new User();
                $entity3->setName("Andy C");

                $session->store($entity1);
                $session->store($entity2);
                $session->store($entity3);
                $session->saveChanges();

                $session->delete($entity1);
                $session->delete("users/2");
                $session->delete("users/3");
                $session->saveChanges();

                $users = $session->load(User::class, ["users/1", "users/2", "users/3"]);
                $this->assertCount(3, $users);
                foreach ($users as $user) {
                    $this->assertNull($user);
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanLoadWithInclude(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $address = new Address();
                $address->setCity("London");
                $address->setCountry("UK");
                $session->store($address);

                $user = new User();
                $user->setName("Adam");
                $user->setAddressId($session->advanced()->getDocumentId($address));
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->include("addressId")->load(User::class, "users/1-A");
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());

                $address = $session->load(Address::class, $user->getAddressId());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
                $this->assertNotNull($address);
                $this->assertEquals("London", $address->getCity());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
