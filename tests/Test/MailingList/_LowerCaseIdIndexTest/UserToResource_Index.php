<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

use RavenDB\Documents\Indexes\AbstractIndexCreationTask;

class UserToResource_Index extends AbstractIndexCreationTask
{
    public function __construct()
    {
        parent::__construct();
        $this->map = "from u in docs.Users " .
            "from rgs in u.resourceUserGroups.Select(x => LoadDocument(x.id, \"ResourceUserGroups\").resourceGroups) " .
            "from rs in ((IEnumerable<dynamic>)rgs).Select(y => LoadDocument(y.id, \"ResourceGroups\").resources) " .
            "select new { userId = Id(u), name = u.name, resources = ((IEnumerable<dynamic>)rs).Select(r => r.id).GroupBy(x => x).Select(x => x.Key) }";
        $this->reduce = "from doc in results group doc by doc.userId into g " .
            "select new { userId = g.Key, name = g.Select(x => x.name).First(), resources = g.SelectMany(x => x.resources).GroupBy(x => x).Select(x => x.Key) }";
    }
}
