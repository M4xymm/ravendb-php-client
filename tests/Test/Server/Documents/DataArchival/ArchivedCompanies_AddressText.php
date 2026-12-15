<?php

namespace tests\RavenDB\Test\Server\Documents\DataArchival;

use RavenDB\Documents\DataArchival\ArchivedDataProcessingBehavior;
use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;

class ArchivedCompanies_AddressText extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from company in docs.Companies select new { addressText = company.address1 }";
        $this->index("addressText", FieldIndexing::search());
        $this->setArchivedDataProcessingBehavior(ArchivedDataProcessingBehavior::archivedOnly());
    }
}
