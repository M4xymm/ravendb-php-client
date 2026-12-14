<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Exceptions\IllegalArgumentException;
use stdClass;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11073Test extends RemoteTestBase
{
    public function testGettingAttachmentNamesForUnstoredEntityShouldThrow(): void
    {
        $store = $this->getDocumentStore("t8_11073");
        try {
            $session = $store->openSession();
            try {
                $this->expectException(IllegalArgumentException::class);
                $this->expectExceptionMessage("is not associated with the session. You need to track the entity in the session.");
                $session->advanced()->attachments()->getNames(new stdClass());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
