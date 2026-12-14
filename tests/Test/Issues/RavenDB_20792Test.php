<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Operations\Attachments\PutAttachmentOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_20792Test extends RemoteTestBase
{
    public function testCanUpdateAttachmentWithOptimisticConcurrency(): void
    {
        $store = $this->getDocumentStore("t8_20792");
        try {
            $id = "users/1";
            $attachmentName = "profile.png";

            $session = $store->openSession();
            try {
                $session->store(new User(), $id);
                $session->advanced()->attachments()->store($id, $attachmentName, implode(array_map("chr", [1, 2, 3])), "image/png");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $changeVector = $session->advanced()->attachments()->get($id, $attachmentName)->getDetails()->getChangeVector();
            } finally {
                $session->close();
            }

            $result = $store->operations()->send(new PutAttachmentOperation($id, $attachmentName, implode(array_map("chr", [4, 5, 6])), "image/jpg", $changeVector));
            $this->assertEquals("image/jpg", $result->getContentType());
        } finally {
            $store->close();
        }
    }
}
