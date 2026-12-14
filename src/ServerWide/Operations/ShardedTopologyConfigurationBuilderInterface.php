<?php

namespace RavenDB\ServerWide\Operations;

use Closure;
use RavenDB\ServerWide\DatabaseTopology;
use RavenDB\ServerWide\OrchestratorTopology;

interface ShardedTopologyConfigurationBuilderInterface
{
    public function orchestrator(OrchestratorTopology|Closure $topologyOrBuilder): ShardedTopologyConfigurationBuilderInterface;

    public function addShard(int $shardNumber, DatabaseTopology|Closure $topologyOrBuilder): ShardedTopologyConfigurationBuilderInterface;
}
