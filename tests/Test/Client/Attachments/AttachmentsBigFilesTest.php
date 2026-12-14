<?php

namespace tests\RavenDB\Test\Client\Attachments;

use RavenDB\Documents\Operations\Attachments\PutAttachmentOperation;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class AttachmentsBigFilesTest extends RemoteTestBase
{
    private const DATABASE = "t8_attachments_big_files";
    private const SIZE = 10;
    private const HASH = "i1enlqXQfLBMwWFN/CrLP3PtxxLX9DNhnKO75muxX0k=";

    public function testBatchRequestWithLongMultiPartSections(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users/1");
                $session->advanced()->attachments()->store($user, "big-file", self::dummyStream(self::SIZE));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $attachment = $session->advanced()->attachments()->get($user, "big-file");

                $this->assertStringContainsString("A:2", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("big-file", $attachment->getDetails()->getName());
                $this->assertEquals(self::HASH, $attachment->getDetails()->getHash());
                $this->assertEquals(self::SIZE, $attachment->getDetails()->getSize());
                $this->assertEquals("", $attachment->getDetails()->getContentType());
                $this->assertEquals(self::dummyBytes(self::SIZE), $attachment->getData());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testSupportHugeAttachment(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $stream = self::dummyStream(self::SIZE);
            $result = $store->operations()->send(new PutAttachmentOperation("users/1", "huge-file", $stream));
            $this->assertStringContainsString("A:2", $result->getChangeVector());
            $this->assertEquals("huge-file", $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("", $result->getContentType());
            $this->assertEquals(self::HASH, $result->getHash());
            $this->assertEquals(self::SIZE, $result->getSize());
            $this->assertEquals(self::SIZE, ftell($stream));

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $attachment = $session->advanced()->attachments()->get($user, "huge-file");

                $this->assertEquals(self::dummyBytes(self::SIZE), $attachment->getData());
                $this->assertStringContainsString("A:2", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("huge-file", $attachment->getDetails()->getName());
                $this->assertEquals(self::HASH, $attachment->getDetails()->getHash());
                $this->assertEquals(self::SIZE, $attachment->getDetails()->getSize());
                $this->assertEquals("", $attachment->getDetails()->getContentType());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private static function dummyBytes(int $size): string
    {
        return implode(array_map(fn(int $i) => chr($i % 256), range(0, $size - 1)));
    }

    /** @return resource */
    private static function dummyStream(int $size)
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, self::dummyBytes($size));
        rewind($stream);
        return $stream;
    }
}
