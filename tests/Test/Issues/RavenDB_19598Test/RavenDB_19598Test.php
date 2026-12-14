<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19598Test;

use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19598Test extends RemoteTestBase
{
    public function testRefreshOverload(): void
    {
        $store = $this->getDocumentStore("t14_19598_refresh");
        try {
            $session = $store->openSession();
            try {
                $docs = [
                    SimpleDoc::create("TestDoc0", "State0"),
                    SimpleDoc::create("TestDoc1", "State1"),
                    SimpleDoc::create("TestDoc2", "State2"),
                ];
                foreach ($docs as $doc) {
                    $session->store($doc);
                }
                $session->saveChanges();

                $sd = $session->load(SimpleDoc::class, "TestDoc0");
                $sd1 = $session->load(SimpleDoc::class, "TestDoc1");
                $sd2 = $session->load(SimpleDoc::class, "TestDoc2");
                $this->assertEquals("State0", $sd->name);
                $this->assertEquals("State1", $sd1->name);
                $this->assertEquals("State2", $sd2->name);

                $sd->name = "grossesNashorn";
                $sd1->name = "kleinesNashorn";
                $sd2->name = "krassesNashorn";
                $session->saveChanges();

                $sd->name = "schwarzeKraehe";
                $sd1->name = "weisseKraehe";
                $sd2->name = "gelbeKraehe";

                $session->advanced()->refresh([$sd, $sd1, $sd2]);

                $this->assertEquals("grossesNashorn", $sd->name);
                $this->assertEquals("kleinesNashorn", $sd1->name);
                $this->assertEquals("krassesNashorn", $sd2->name);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testRefreshOverloadSameDocs(): void
    {
        $store = $this->getDocumentStore("t14_19598_same_docs");
        try {
            $session = $store->openSession();
            try {
                $session->store(SimpleDoc::create("TestDoc0", "State0"));
                $session->saveChanges();

                $sd = $session->load(SimpleDoc::class, "TestDoc0");
                $this->assertEquals("State0", $sd->name);

                $sd->name = "grossesNashorn";
                $session->saveChanges();

                $sd->name = "schwarzeKraehe";

                $session->advanced()->refresh([$sd, $sd, $sd]);

                $this->assertEquals("grossesNashorn", $sd->name);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testRefreshOverloadWithDocDeletion(): void
    {
        $store = $this->getDocumentStore("t14_19598_deletion");
        try {
            $session = $store->openSession();
            try {
                $session->store(SimpleDoc::create("TestDoc0", "State0"));
                $session->store(SimpleDoc::create("TestDoc1", "State1"));
                $session->saveChanges();

                $sd = $session->load(SimpleDoc::class, "TestDoc0");
                $sd1 = $session->load(SimpleDoc::class, "TestDoc1");
                $this->assertEquals("State0", $sd->name);
                $this->assertEquals("State1", $sd1->name);

                $sd->name = "grossesNashorn";
                $sd1->name = "kleinesNashorn";
                $session->saveChanges();

                $sd->name = "schwarzeKraehe";
                $sd1->name = "weisseKraehe";

                $session2 = $store->openSession();
                try {
                    $session2->delete($sd->id);
                    $session2->saveChanges();
                } finally {
                    $session2->close();
                }

                $this->expectException(IllegalStateException::class);
                $session->advanced()->refresh([$sd, $sd1]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
