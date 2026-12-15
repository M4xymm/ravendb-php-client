<?php

namespace tests\RavenDB\Test\Issues\RavenDB_18657Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_18657Test extends RemoteTestBase
{
    public function testCanGetFieldsWithDifferentCasing(): void
    {
        $store = $this->getDocumentStore("t17b_18657");
        try {
            $user = new User();
            $user->Name = "Grisha";
            $user->name = "Shahar";

            $session = $store->openSession();
            try {
                $session->store($user);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $documentQuery = $session->advanced()->documentQuery(User::class)->selectFields(User::class, "Name", "name");

                $this->assertEquals("from 'Users' select Name, name", $documentQuery->toString());

                $results = $documentQuery->toList();
                $this->assertEquals("Grisha", $results[0]->Name);
                $this->assertEquals("Shahar", $results[0]->name);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
