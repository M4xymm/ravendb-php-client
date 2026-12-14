<?php

namespace RavenDB\ServerWide\Operations;

interface TopologyConfigurationBuilderBaseInterface
{
    public function addNode(string $nodeTag): static;

    public function enableDynamicNodesDistribution(): TopologyConfigurationBuilderInterface;
}
