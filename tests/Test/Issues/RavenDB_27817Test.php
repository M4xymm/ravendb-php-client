<?php

namespace tests\RavenDB\Test\Issues;

use PHPUnit\Framework\Attributes\TestWith;
use stdClass;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class RavenDB_27817Test extends RemoteTestBase
{
    #[TestWith(['docs/ẞ"'])]
    #[TestWith(['docs/aẞẞb"c\\d'])]
    public function testCanLoadDocumentWhoseIdLowercaseHasDifferentUtf8Length(string $id): void
    {
        if (TestRunGuard::isServerVersionAtLeast(7, 1) && !TestRunGuard::isServerVersionAtLeast(7, 2)) {
            $this->markTestSkipped('The RavenDB 7.1 server does not have the RavenDB-27817 fix.');
        }

        $store = $this->getDocumentStore('t19_lowercase_utf8_id');
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName('test');
                $session->store($user, $id);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $document = $session->load(stdClass::class, $id);
                $this->assertNotNull($document);
                $this->assertEquals($id, $session->advanced()->getDocumentId($document));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
