<?php

namespace tests\RavenDB\Test\Client\_BlittableVectorIntegrationTest;

use RavenDB\Documents\RavenVector;
use RavenDB\Documents\Session\SessionOptions;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class BlittableVectorIntegrationTest extends RemoteTestBase
{
    public function testCanReadBlittableVector(): void
    {
        if (!TestRunGuard::isServerVersionAtLeast(7, 0)) {
            $this->markTestSkipped("Vectors require RavenDB 7.0 or later.");
        }

        $array = [0.1, 0.1, 0.1, 0.1];
        $array2 = array_map(fn($x) => $x * 2, $array);

        $sessionOptions = new SessionOptions();
        $sessionOptions->setNoCaching(true);

        $store = $this->getDocumentStore("patching");
        try {
            $session = $store->openSession($sessionOptions);
            try {
                $user = new User();
                $user->setVector(new RavenVector($array));
                $user->setCopiedVector(new RavenVector($array2));
                $session->store($user);
                $session->saveChanges();
                $id = $user->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession($sessionOptions);
            try {
                $valueFromServer = $session->load(User::class, $id);
                $this->assertEqualsWithDelta($array, $valueFromServer->getVector()->getEmbedding(), 0.000001);
                $this->assertEqualsWithDelta($array2, $valueFromServer->getCopiedVector()->getEmbedding(), 0.000001);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
