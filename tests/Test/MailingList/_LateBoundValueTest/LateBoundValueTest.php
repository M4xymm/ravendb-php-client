<?php

namespace tests\RavenDB\Test\MailingList\_LateBoundValueTest;

use tests\RavenDB\RemoteTestBase;

class LateBoundValueTest extends RemoteTestBase
{
    public function testCanLoadDoc(): void
    {
        $store = $this->getDocumentStore("t18_late_bound_value");
        try {
            $session = $store->openSession();
            try {
                $sampleData = new SampleData();
                $sampleData->name = "RavenDB";
                $sampleData->anotherProp = "AnotherProp";
                $session->store($sampleData);
                $id = $sampleData->id;
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $result = $session->load(SampleData::class, $id);
                $this->assertEquals("RavenDB", $result->name);
                $this->assertEquals("AnotherProp", $result->anotherProp);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
