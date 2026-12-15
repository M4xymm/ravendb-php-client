<?php

namespace tests\RavenDB\Test\MailingList\_ConcurrencyTestsTest;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class ConcurrencyTestsTest extends RemoteTestBase
{
    public function testCanSaveReferencingAndReferencedDocumentsInOneGo(): void
    {
        $store = $this->getDocumentStore('t19_save_referencing_documents');
        try {
            (new Sections())->execute($store);

            $session = $store->openSession();
            try {
                $referenced = new User();
                $referenced->setId('sections/1');
                $session->store($referenced);

                $referencing = new User();
                $referencing->setId('sections/2');
                $referencing->setAddressId('sections/1');
                $session->store($referencing);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $session->advanced()->setUseOptimisticConcurrency(true);

                $users = $session->query(User::class)->toList();
                $this->assertCount(2, $users);
                foreach ($users as $user) {
                    $user->setCount($user->getCount() + 1);
                }

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(1, $session->load(User::class, 'sections/1')->getCount());
                $this->assertEquals(1, $session->load(User::class, 'sections/2')->getCount());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
