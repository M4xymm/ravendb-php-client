<?php

namespace tests\RavenDB\Test\Issues\RavenDB_12657Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_12657Test extends RemoteTestBase
{
    public function testShouldNotThrowConcurrencyException(): void
    {
        $store = $this->getDocumentStore("t10_12657");
        try {
            $session = $store->openSession();
            try {
                $ent = new EntAttachment("ent");
                $ent2 = new EntAttachment("ent2");
                $ent3 = new EntAttachment("ent3");

                $session->store($ent);
                $session->store($ent2);
                $session->store($ent3);

                $session->advanced()->attachments()->store($ent, "name", "");
                $session->saveChanges();

                $session->advanced()->attachments()->copy($ent, "name", $ent2, "name");
                $session->saveChanges();

                $this->renameAll("-new", $ent, $ent2, $ent3);
                $session->saveChanges();

                $session->advanced()->attachments()->move($ent, "name", $ent3, "name");
                $session->saveChanges();

                $this->renameAll("-new", $ent, $ent2, $ent3);
                $session->saveChanges();

                $session->advanced()->attachments()->delete($ent2, "name");
                $session->saveChanges();

                $this->renameAll("-new-new", $ent, $ent2, $ent3);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $ent = new EntAttachment("ent");
                $ent2 = new EntAttachment("ent2");

                $session->store($ent);
                $session->store($ent2);

                $this->incrementLikesAndDislikes($session, $ent, $ent2);
                $session->saveChanges();

                $this->renameAll("-new", $ent, $ent2);
                $session->saveChanges();

                $this->incrementLikesAndDislikes($session, $ent, $ent2);
                $session->saveChanges();

                $this->renameAll("-new-new", $ent, $ent2);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $this->expectNotToPerformAssertions();
        } finally {
            $store->close();
        }
    }

    private function renameAll(string $suffix, EntAttachment ...$entities): void
    {
        foreach ($entities as $index => $entity) {
            $entity->setName("ent" . ($index === 0 ? "" : $index + 1) . $suffix);
        }
    }

    private function incrementLikesAndDislikes($session, EntAttachment ...$entities): void
    {
        foreach ($entities as $entity) {
            $session->countersFor($entity)->increment("Likes");
            $session->countersFor($entity)->increment("Dislikes");
        }
    }
}
