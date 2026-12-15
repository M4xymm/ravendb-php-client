<?php

namespace tests\RavenDB\Test\Issues\RavenDB_15746Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class Orders_ByOrderedAtAndShippedAt extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from o in docs.Orders select new { o.orderedAt, o.shippedAt }";
    }
}
