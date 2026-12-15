<?php

namespace tests\RavenDB\Test\Issues\RavenDB_16902Test;

use PHPUnit\Framework\Attributes\DataProvider;
use tests\RavenDB\RemoteTestBase;

class RavenDB_16902Test extends RemoteTestBase
{
    public static function descriptions(): array
    {
        return [
            "control character" => ["\u{0002}"],
            "null character" => ["ab\0ac"],
        ];
    }

    #[DataProvider("descriptions")]
    public function testDocumentWithUnicodeCharacterShouldNotHaveChangesOnLoad(string $description): void
    {
        $this->assertNoChangesOnLoad($description);
    }

    public function testDocumentWithCompressedUnicodeStringShouldNotHaveChangesOnLoad(): void
    {
        $this->assertNoChangesOnLoad(str_repeat("\u{0003}", 4096));
    }

    private function assertNoChangesOnLoad(string $description): void
    {
        $store = $this->getDocumentStore("t15_16902");
        try {
            $session = $store->openSession();
            try {
                $doc = new TestDoc();
                $doc->id = "doc/1";
                $doc->description = $description;
                $session->store($doc);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $doc = $session->load(TestDoc::class, "doc/1");
                $this->assertFalse($session->advanced()->hasChanges());
                $this->assertFalse($session->advanced()->hasChanged($doc));
                $this->assertSame($description, $doc->description);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
