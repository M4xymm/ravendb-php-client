<?php

namespace tests\RavenDB\Test\Bugs\_EscapeQuotesTest;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class EscapeQuotesTest extends RemoteTestBase
{
    public function testCanProperlyEscapeQuotesInMetadata1(): void
    {
        $this->assertMetadataValueRoundTrips('"Bar"');
    }

    public function testCanProperlyEscapeQuotesInMetadata2(): void
    {
        $this->assertMetadataValueRoundTrips('\"Bar\"');
    }

    private function assertMetadataValueRoundTrips(string $value): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $session->store($user);
                $session->advanced()->getMetadataFor($user)->put("Foo", $value);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1-A");
                $this->assertEquals($value, $session->advanced()->getMetadataFor($user)->get("Foo"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
