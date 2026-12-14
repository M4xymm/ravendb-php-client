<?php

namespace tests\RavenDB\Test\Issues\GH_6008Test;

use tests\RavenDB\RemoteTestBase;

class GH_6008Test extends RemoteTestBase
{
    public function testCanGetIsLoadedTrueForNewValue(): void
    {
        $store = $this->getDocumentStore("t15_gh6008");
        try {
            $session = $store->openSession();
            try {
                $session->store(new Item(), "items-one", null);
                $this->assertTrue($session->advanced()->isLoaded("items-one"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
