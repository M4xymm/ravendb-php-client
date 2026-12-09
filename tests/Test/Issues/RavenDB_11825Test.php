<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\ServerWide\Operations\GetDatabaseNamesOperation;
use tests\RavenDB\RemoteTestBase;

class RavenDB_11825Test extends RemoteTestBase
{
    private ?string $cacheLocation = null;

    protected function customizeStore(DocumentStore &$store): void
    {
        if ($this->cacheLocation !== null) {
            $store->getConventions()->setDisableTopologyCache(false);
            $store->getConventions()->setTopologyCacheLocation($this->cacheLocation);
        }
    }

    public function testTopologyCacheLocationIsSetToTempDirectoryByDefault(): void
    {
        $defaultConventions = DocumentConventions::getDefaultConventions();
        $this->assertEquals(sys_get_temp_dir(), $defaultConventions->getTopologyCacheLocation());
        $this->assertEquals(sys_get_temp_dir(), (new DocumentConventions())->getTopologyCacheLocation());
    }

    public function testCanChangeTopologyCacheLocation(): void
    {
        $this->cacheLocation = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'raven-topology-' . uniqid();
        mkdir($this->cacheLocation);
        try {
            $this->assertEmpty(glob($this->cacheLocation . DIRECTORY_SEPARATOR . '*'));

            $store = $this->getDocumentStore();
            try {
                $store->maintenance()->send(new GetStatisticsOperation());
                $store->maintenance()->server()->send(new GetDatabaseNamesOperation(0, 20));

                $extensions = array_map(
                    fn(string $file) => pathinfo($file, PATHINFO_EXTENSION),
                    glob($this->cacheLocation . DIRECTORY_SEPARATOR . '*')
                );

                $this->assertContains('raven-database-topology', $extensions);
                $this->assertContains('raven-cluster-topology', $extensions);
            } finally {
                $store->close();
            }
        } finally {
            array_map('unlink', glob($this->cacheLocation . DIRECTORY_SEPARATOR . '*'));
            rmdir($this->cacheLocation);
        }
    }
}
