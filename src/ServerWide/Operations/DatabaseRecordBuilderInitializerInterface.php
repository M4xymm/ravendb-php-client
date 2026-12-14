<?php

namespace RavenDB\ServerWide\Operations;

use Closure;
use RavenDB\ServerWide\DatabaseRecord;

interface DatabaseRecordBuilderInitializerInterface
{
    public function regular(string $databaseName): DatabaseRecordBuilderInterface;

    public function sharded(string $databaseName, Closure $builder): ShardedDatabaseRecordBuilderInterface;

    public function toDatabaseRecord(): DatabaseRecord;
}
