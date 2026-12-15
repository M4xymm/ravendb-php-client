<?php

namespace tests\RavenDB\Test\Bugs\_DeserializationAcrossTypesTest;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\RemoteTestBase;

class DeserializationAcrossTypesTest extends RemoteTestBase
{
    public function testCanDeserializeAcrossTypesWhenOriginTypeDoesntExist(): void
    {
        $store = $this->getDocumentStore('t19_deserialization_across_types');
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand('alphas/1', null, [
                'foo' => 'Bar',
                DocumentsMetadata::KEY => [
                    DocumentsMetadata::COLLECTION => 'Alphas',
                    DocumentsMetadata::RAVEN_PHP_TYPE => 'tests\RavenDB\Test\Bugs\Second\Alpha',
                ],
            ]));

            $session = $store->openSession();
            try {
                $alpha = $session->load(Alpha::class, 'alphas/1');
                $this->assertInstanceOf(Alpha::class, $alpha);
                $this->assertEquals('Bar', $alpha->getFoo());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
