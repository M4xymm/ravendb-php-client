<?php

namespace RavenDB\ServerWide\Operations\OngoingTasks;

interface ServerWideTaskInterface
{
    public function getExcludedDatabases(): ?array;

    public function setExcludedDatabases(?array $excludedDatabases): void;
}
