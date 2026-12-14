<?php

namespace RavenDB\Documents\Session;

use RavenDB\Documents\Operations\BulkInsertProgress;
use RavenDB\Primitives\EventArgs;

class BulkInsertOnProgressEventArgs extends EventArgs
{
    public function __construct(private readonly BulkInsertProgress $progress)
    {
    }

    public function getProgress(): BulkInsertProgress
    {
        return $this->progress;
    }
}
