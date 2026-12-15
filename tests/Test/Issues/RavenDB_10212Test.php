<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Type\Duration;
use tests\RavenDB\RemoteTestBase;

class RavenDB_10212Test extends RemoteTestBase
{
    private ?Duration $conventionTimeout = null;

    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setRequestTimeout($this->conventionTimeout);
    }

    public function testCanSetRequestTimeoutInConventions(): void
    {
        $timeout1 = Duration::ofSeconds(55);
        $timeout2 = Duration::ofSeconds(33);

        $store = $this->getDocumentStore("t15_10212");
        try {
            $this->assertNull($store->getConventions()->getRequestTimeout());
            $this->assertNull($store->getRequestExecutor()->getDefaultTimeout());
        } finally {
            $store->close();
        }

        $this->conventionTimeout = $timeout1;
        $store = $this->getDocumentStore("t15_10212");
        try {
            $this->assertEquals($timeout1, $store->getConventions()->getRequestTimeout());
            $this->assertEquals($timeout1, $store->getRequestExecutor()->getDefaultTimeout());

            $withTimeout = $store->setRequestTimeout($timeout2);
            try {
                $this->assertEquals($timeout2, $store->getRequestExecutor()->getDefaultTimeout());
                $this->assertEquals($timeout1, $store->getRequestExecutor("other")->getDefaultTimeout());
            } finally {
                $withTimeout->close();
            }

            $this->assertEquals($timeout1, $store->getRequestExecutor()->getDefaultTimeout());
        } finally {
            $store->close();
        }
    }
}
