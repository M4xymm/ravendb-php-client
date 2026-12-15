<?php

namespace tests\RavenDB\Test\MailingList;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class JoelAsyncTest extends RemoteTestBase
{
    public function testQueryTwiceOnEmptyCollection(): void
    {
        $store = $this->getDocumentStore('t19_query_twice_empty');
        try {
            $session = $store->openSession();
            try {
                $this->assertCount(0, $session->query(User::class)->toList());
                $this->assertCount(0, $session->query(User::class)->toList());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
