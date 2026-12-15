<?php

namespace tests\RavenDB\Test\MailingList\_ProjectingIdFromNestedClassTest;

use tests\RavenDB\RemoteTestBase;

class ProjectingIdFromNestedClassTest extends RemoteTestBase
{
    public function testSelectFields(): void
    {
        $store = $this->getDocumentStore("t18_projecting_id_nested");
        try {
            $store->executeIndex(new Documents_TestIndex());

            $session = $store->openSession();
            try {
                $session->store(new Document());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $results = $session->advanced()->documentQuery(Document::class, Documents_TestIndex::class)
                    ->waitForNonStaleResults()
                    ->selectFields(Result::class)
                    ->toList();

                $this->assertNotEmpty($results);
                foreach ($results as $result) {
                    $this->assertNotEmpty($result->getId());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
