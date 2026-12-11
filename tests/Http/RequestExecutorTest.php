<?php

namespace tests\RavenDB\Http;

use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Session\SucceedRequestEventArgs;
use RavenDB\Documents\Session\TopologyUpdatedEventArgs;
use RavenDB\Http\ClusterRequestExecutor;
use RavenDB\Http\GetDatabaseNamesResponse;
use RavenDB\Http\RequestExecutor;
use RavenDB\Http\UpdateTopologyParameters;

use RavenDB\ServerWide\Operations\GetDatabaseNamesOperation;
use tests\RavenDB\RemoteTestBase;

class RequestExecutorTest extends RemoteTestBase
{
    public function testCanFetchDatabasesNames()
    {
        $conventions = new DocumentConventions();

        /** @var DocumentStore $store */
        $store = $this->getDocumentStore();

        try {
//            executor = RequestExecutor.create(
//                  store.getUrls(),
//                  store.getDatabase(),
//                  null,
//                  null,
//                  null,
//                  store.getExecutorService(),
//                  conventions
//            );
            $executor = RequestExecutor::create($store->getUrls(), $store->getDatabase(), $store->getAuthOptions(), $conventions);

            $succeededUrls = [];
            $executor->addOnSucceedRequestListener(function ($sender, SucceedRequestEventArgs $event) use (&$succeededUrls) {
                $succeededUrls[] = $event->getUrl();
            });

            $databaseNamesOperation = new GetDatabaseNamesOperation(0, 20);

            $command = $databaseNamesOperation->getCommand($conventions);
            $executor->execute($command);

            /** @var GetDatabaseNamesResponse $dbNames */
            $dbNames = $command->getResult();

            $this->assertContains($store->getDatabase(), $dbNames->toArray());

            $this->assertNotEmpty($succeededUrls);

            $this->assertNotEmpty($executor->getLastServerVersion());
        } finally {
            $store->close();
        }
    }

    public function testClusterExecutorTracksTopologyEtag(): void
    {
        $store = $this->getDocumentStore();
        try {
            $conventions = new DocumentConventions();
            $executor = ClusterRequestExecutor::create($store->getUrls(), null, $store->getAuthOptions(), $conventions);

            $command = (new GetDatabaseNamesOperation(0, 20))->getCommand($conventions);
            $executor->execute($command);

            $this->assertGreaterThan(0, $executor->getTopologyEtag());
        } finally {
            $store->close();
        }
    }

    public function testTopologyUpdatedEventCarriesReason(): void
    {
        $store = $this->getDocumentStore();
        try {
            $executor = $store->getRequestExecutor();

            $reasons = [];
            $executor->addOnTopologyUpdatedListener(function ($sender, TopologyUpdatedEventArgs $event) use (&$reasons) {
                $this->assertNotNull($event->getTopology());
                $reasons[] = $event->getReason();
            });

            $parameters = new UpdateTopologyParameters($executor->getPreferredNode()->currentNode);
            $parameters->setDebugTag("test-reason");
            $executor->updateTopologyAsync($parameters);

            $this->assertEquals(["test-reason"], $reasons);
        } finally {
            $store->close();
        }
    }
}
