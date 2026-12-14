<?php

namespace tests\RavenDB\ServerWide\Commands;

use RavenDB\Http\ServerNode;
use RavenDB\Http\Topology;
use RavenDB\ServerWide\Commands\GetDatabaseTopologyCommand;
use tests\RavenDB\RemoteTestBase;

class GetTopologyTest extends RemoteTestBase
{
    public function testCanGetTopology(): void
    {
        $store = $this->getDocumentStore();
        try {

            $command = new GetDatabaseTopologyCommand();

            $store->getRequestExecutor()->execute($command);

            /** @var Topology $result */
            $result = $command->getResult();

            $this->assertNotNull($result);

            $this->assertNotNull($result->getEtag());

            $this->assertCount(1, $result->getNodes());

            /** @var ServerNode $serverNode */
            $serverNode = $result->getNodes()->first();

            $this->assertEquals($store->getUrls()->first(), $serverNode->getUrl());

            $this->assertEquals($store->getDatabase(), $serverNode->getDatabase());

            $this->assertEquals('A', $serverNode->getClusterTag());

            $this->assertTrue($serverNode->getServerRole()->isMember());

            $this->assertNotEmpty($serverNode->getServerVersion());

            $this->assertCount(0, $result->getPromotables());

        } finally {
            $store->close();
        }
    }

    public function testTopologyUrlCarriesPrivateUrlsAndPromotablesFlags(): void
    {
        $node = new ServerNode();
        $node->setUrl('http://127.0.0.1:8080');
        $node->setDatabase('db1');

        $this->assertEquals(
            'http://127.0.0.1:8080/topology?name=db1',
            (new GetDatabaseTopologyCommand())->createUrl($node)
        );
        $this->assertEquals(
            'http://127.0.0.1:8080/topology?name=db1&private=true&includePromotables=true',
            (new GetDatabaseTopologyCommand(null, null, true, true))->createUrl($node)
        );
    }
}
