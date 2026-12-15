<?php

namespace tests\RavenDB\Test\Issues\RavenDb827Test;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;
use RavenDB\Documents\Indexes\FieldIndexing;

class TranDocumentIndex extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from doc in docs.TranDocuments select new { _ = doc.trans.Select(x => CreateField(\"trans_\" + x.Key, x.Value)) }";
        $this->index("trans_en", FieldIndexing::search());
        $this->index("trans_fi", FieldIndexing::search());
    }
}
