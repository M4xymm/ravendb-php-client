<?php

namespace tests\RavenDB\Test\Issues\RavenDB_8917Test;

use RavenDB\Documents\DocumentStoreInterface;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8917Test extends RemoteTestBase
{
    private const DOC_ID = "test";

    public function testCanChangeFromNullToArray(): void
    {
        $store = $this->getDocumentStore("t15_8917");
        try {
            self::storeState($store, ApplicationFiles::create(null, ["aa", "bb"]));

            $session = $store->openSession();
            try {
                $application = $session->load(ApplicationState::class, self::DOC_ID);
                $application->files = ApplicationFiles::create(["1", "2"], ["aa", "bb"]);

                $changes = $session->advanced()->whatChanged();
                $this->assertCount(1, $changes);
                $this->assertCount(1, $changes[self::DOC_ID]);

                $change = $changes[self::DOC_ID][0];
                $this->assertEquals("excluded", $change->getFieldName());
                $this->assertTrue($change->getChange()->isFieldChanged());
                $this->assertNull($change->getFieldOldValue());
                $this->assertEquals(["1", "2"], $change->getFieldNewValue());

                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanChangeFromArrayToNull(): void
    {
        $store = $this->getDocumentStore("t15_8917");
        try {
            self::storeState($store, ApplicationFiles::create(["aa", "bb"], ["aa", "bb"]));

            $session = $store->openSession();
            try {
                $application = $session->load(ApplicationState::class, self::DOC_ID);
                $application->files = ApplicationFiles::create(null, ["1", "2"]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $files = $session->load(ApplicationState::class, self::DOC_ID)->files;
                $this->assertNull($files->excluded);
                $this->assertEquals(["1", "2"], $files->ignored);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function storeState(DocumentStoreInterface $store, ApplicationFiles $files): void
    {
        $session = $store->openSession();
        try {
            $state = new ApplicationState();
            $state->name = "Grisha";
            $state->files = $files;
            $session->store($state, self::DOC_ID);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
