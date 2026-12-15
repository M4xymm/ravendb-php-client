<?php

namespace tests\RavenDB\Test\Bugs;

use RavenDB\Constants\DocumentsMetadata;
use Ramsey\Uuid\Uuid;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class ChangeVectorExistsTest extends RemoteTestBase
{
    public function testWhenSavingThenGetsChangeVector(): void
    {
        $store = $this->getDocumentStore('t19_change_vector_exists');
        try {
            $user = new User();
            $user->setId(Uuid::uuid4()->toString());
            $user->setName('foo');

            $session = $store->openSession();
            try {
                $session->store($user);
                $session->saveChanges();

                $this->assertNotNull($session->advanced()->getMetadataFor($user)->get(DocumentsMetadata::CHANGE_VECTOR));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $loaded = $session->load(User::class, $user->getId());
                $this->assertNotNull($session->advanced()->getMetadataFor($loaded)->get(DocumentsMetadata::CHANGE_VECTOR));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
