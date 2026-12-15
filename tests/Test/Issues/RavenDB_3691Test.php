<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class RavenDB_3691Test extends RemoteTestBase
{
    public function testCanPutDocumentWithMetadataPropertyBeingNull(): void
    {
        $store = $this->getDocumentStore('t19_metadata_property_null');
        try {
            $command = new PutDocumentCommand('test', null, [DocumentsMetadata::KEY => ['Foo' => null]]);
            $store->getRequestExecutor()->execute($command);

            $this->assertEquals('test', $command->getResult()->getId());
        } finally {
            $store->close();
        }
    }
}
