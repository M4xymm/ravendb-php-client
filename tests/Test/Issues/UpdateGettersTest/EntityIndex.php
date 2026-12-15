<?php

namespace tests\RavenDB\Test\Issues\UpdateGettersTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class EntityIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from entity in docs.Entities select new { entity.getter }";
    }
}
