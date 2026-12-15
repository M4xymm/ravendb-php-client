<?php

namespace tests\RavenDB\Test\Bugs\_GenericsTest;

use tests\RavenDB\RemoteTestBase;

class GenericsTest extends RemoteTestBase
{
    public function testWithoutGenerics(): void
    {
        $store = $this->getDocumentStore("t17b_generics");
        try {
            $session = $store->openSession();
            try {
                $node = new TestNode();
                $node->id = "12345";
                $node->latitude = 51.1;
                $node->longitude = 52.2;
                $session->store($node);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $loaded = $session->load(TestNode::class, "12345");
                $this->assertEquals(51.1, $loaded->latitude);
                $this->assertEquals(52.2, $loaded->longitude);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
