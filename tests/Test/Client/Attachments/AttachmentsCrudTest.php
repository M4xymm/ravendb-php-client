<?php

namespace tests\RavenDB\Test\Client\Attachments;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Attachments\AttachmentType;
use RavenDB\Documents\Commands\DeleteDocumentCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\Attachments\DeleteAttachmentOperation;
use RavenDB\Documents\Operations\Attachments\GetAttachmentOperation;
use RavenDB\Documents\Operations\Attachments\PutAttachmentOperation;
use RavenDB\Documents\Operations\GetStatisticsOperation;
use RavenDB\Documents\Operations\PatchOperation;
use RavenDB\Documents\Operations\PatchRequest;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class AttachmentsCrudTest extends RemoteTestBase
{
    private const DATABASE = "t8_attachments_crud";

    private const HASH_1_2_3 = "EcDnm3HDl2zNDALRMQ4lFsCO3J2Lb1fM1oDWOk2Octo=";
    private const HASH_1_TO_5 = "Arg5SgIJzdjSTeY6LYtQHlyNiTPmvBLHbr/Cypggeco=";
    private const HASH_10_TO_50 = "igkD5aEdkdAsAB/VpYm1uFlfZIP9M2LSUsD6f6RVW9U=";

    public function testPutAttachments(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $names = ["profile.png", "background-photo.jpg", "fileNAME_#$1^%_בעברית.txt"];

            $result = $store->operations()->send(new PutAttachmentOperation("users/1", $names[0], self::bytes([1, 2, 3]), "image/png"));
            $this->assertStringContainsString("A:2", $result->getChangeVector());
            $this->assertEquals($names[0], $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("image/png", $result->getContentType());
            $this->assertEquals(self::HASH_1_2_3, $result->getHash());
            $this->assertEquals(3, $result->getSize());

            $result = $store->operations()->send(new PutAttachmentOperation("users/1", $names[1], self::bytes([10, 20, 30, 40, 50]), "ImGgE/jPeG"));
            $this->assertStringContainsString("A:4", $result->getChangeVector());
            $this->assertEquals($names[1], $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("ImGgE/jPeG", $result->getContentType());
            $this->assertEquals(self::HASH_10_TO_50, $result->getHash());
            $this->assertEquals(5, $result->getSize());

            $result = $store->operations()->send(new PutAttachmentOperation("users/1", $names[2], self::bytes([1, 2, 3, 4, 5])));
            $this->assertStringContainsString("A:6", $result->getChangeVector());
            $this->assertEquals($names[2], $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("", $result->getContentType());
            $this->assertEquals(self::HASH_1_TO_5, $result->getHash());
            $this->assertEquals(5, $result->getSize());

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $metadata = $session->advanced()->getMetadataFor($user);
                $this->assertEquals("HasAttachments", $metadata->get(DocumentsMetadata::FLAGS));

                $attachments = $metadata->get(DocumentsMetadata::ATTACHMENTS);
                $this->assertCount(3, $attachments);

                $orderedNames = $names;
                sort($orderedNames);
                $expected = [[self::HASH_10_TO_50, 5], [self::HASH_1_TO_5, 5], [self::HASH_1_2_3, 3]];
                foreach ($orderedNames as $i => $name) {
                    $this->assertEquals($name, $attachments[$i]["Name"]);
                    $this->assertEquals($expected[$i][0], $attachments[$i]["Hash"]);
                    $this->assertEquals($expected[$i][1], $attachments[$i]["Size"]);
                }
            } finally {
                $session->close();
            }

            $this->assertAttachmentCount($store, 3, 3);

            $session = $store->openSession();
            try {
                $expected = [
                    [self::bytes([1, 2, 3]), "image/png", self::HASH_1_2_3],
                    [self::bytes([10, 20, 30, 40, 50]), "ImGgE/jPeG", self::HASH_10_TO_50],
                    [self::bytes([1, 2, 3, 4, 5]), "", self::HASH_1_TO_5],
                ];
                foreach ($names as $i => $name) {
                    $attachment = $session->advanced()->attachments()->get("users/1", $name);
                    $this->assertStringContainsString("A:" . (2 + 2 * $i), $attachment->getDetails()->getChangeVector());
                    $this->assertEquals($name, $attachment->getDetails()->getName());
                    $this->assertEquals($expected[$i][0], $attachment->getData());
                    $this->assertEquals($expected[$i][1], $attachment->getDetails()->getContentType());
                    $this->assertEquals($expected[$i][2], $attachment->getDetails()->getHash());
                    $this->assertEquals(strlen($expected[$i][0]), $attachment->getDetails()->getSize());
                }

                $this->assertNull($session->advanced()->attachments()->get("users/1", "not-there"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public static function specialCharProvider(): array
    {
        return [
            ["\r\n", null],
            ["\\", "\\"],
            ["/", "/"],
            ["5", "5"],
        ];
    }

    #[DataProvider('specialCharProvider')]
    public function testPutAndGetSpecialChar(string $nameAndContentType, ?string $expectedContentType): void
    {
        $name = "aA" . $nameAndContentType;
        if ($expectedContentType !== null) {
            $expectedContentType = "aA" . $expectedContentType;
        }

        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $result = $store->operations()->send(new PutAttachmentOperation("users/1", $name, self::bytes([1, 2, 3]), $name));
            $this->assertStringStartsWith("A:2", $result->getChangeVector());
            $this->assertEquals($name, $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals($name, $result->getContentType());
            $this->assertEquals(3, $result->getSize());

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $metadata = $session->advanced()->getMetadataFor($user);
                $this->assertEquals("HasAttachments", $metadata->get(DocumentsMetadata::FLAGS));
                $attachments = $metadata->get(DocumentsMetadata::ATTACHMENTS);
                $this->assertCount(1, $attachments);
                $this->assertEquals($name, $attachments[0]["Name"]);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $attachment = $session->advanced()->attachments()->get("users/1", $name);
                $this->assertEquals($name, $attachment->getDetails()->getName());
                $this->assertEquals(self::bytes([1, 2, 3]), $attachment->getData());
                $this->assertEquals($expectedContentType, $attachment->getDetails()->getContentType());
                $this->assertEquals(3, $attachment->getDetails()->getSize());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testDeleteAttachments(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            for ($i = 1; $i <= 3; $i++) {
                $store->operations()->send(new PutAttachmentOperation("users/1", "file" . $i, self::sequence(3 * $i), "image/png"));
            }
            $this->assertAttachmentCount($store, 3);

            $store->operations()->send(new DeleteAttachmentOperation("users/1", "file2"));
            $this->assertAttachmentCount($store, 2);

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $metadata = $session->advanced()->getMetadataFor($user);
                $this->assertEquals("HasAttachments", $metadata->get(DocumentsMetadata::FLAGS));
                $attachments = $metadata->get(DocumentsMetadata::ATTACHMENTS);
                $this->assertCount(2, $attachments);
                $this->assertEquals("file1", $attachments[0]["Name"]);
                $this->assertEquals(self::HASH_1_2_3, $attachments[0]["Hash"]);
                $this->assertEquals("file3", $attachments[1]["Name"]);
                $this->assertEquals("NRQuixiqj+xvEokF6MdQq1u+uH1dk/gk2PLChJQ58Vo=", $attachments[1]["Hash"]);
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $attachment = $session->advanced()->attachments()->get("users/1", "file1");
                $this->assertStringContainsString("A:2", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("file1", $attachment->getDetails()->getName());
                $this->assertEquals(self::HASH_1_2_3, $attachment->getDetails()->getHash());
                $this->assertEquals(self::sequence(3), $attachment->getData());

                $attachment = $session->advanced()->attachments()->get("users/1", "file3");
                $this->assertStringContainsString("A:6", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("file3", $attachment->getDetails()->getName());
                $this->assertEquals("NRQuixiqj+xvEokF6MdQq1u+uH1dk/gk2PLChJQ58Vo=", $attachment->getDetails()->getHash());
                $this->assertEquals(self::sequence(9), $attachment->getData());
            } finally {
                $session->close();
            }

            $store->getRequestExecutor()->execute(new DeleteDocumentCommand("users/1"));
            $this->assertAttachmentCount($store, 0, null, 0);
        } finally {
            $store->close();
        }
    }

    public function testPutAndDeleteAttachmentsWithTheSameStream_AlsoTestBigStreams(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            for ($i = 1; $i <= 3; $i++) {
                $this->storeUser($store, "users/" . $i, "Fitzchak " . $i);
                $store->operations()->send(new PutAttachmentOperation("users/" . $i, "file" . $i, self::sequence(128 * 1024), "image/png"));
            }
            $store->operations()->send(new PutAttachmentOperation("users/1", "big-file", self::sequence(999 * 1024), "image/png"));
            $this->assertAttachmentCount($store, 2, 4, 3);

            $session = $store->openSession();
            try {
                $attachment = $session->advanced()->attachments()->get("users/3", "file3");
                $this->assertStringStartsWith("A:8", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("file3", $attachment->getDetails()->getName());
                $this->assertEquals("uuBtr5rVX6NAXzdW2DhuG04MGGyUzFzpS7TelHw3fJQ=", $attachment->getDetails()->getHash());
                $this->assertEquals(128 * 1024, $attachment->getDetails()->getSize());
                $this->assertTrue(self::sequence(128 * 1024) === $attachment->getData());

                $this->assertNull($store->operations()->send(new GetAttachmentOperation("users/1", "file3", AttachmentType::document(), "B:50-nonexistent")));

                $attachment = $session->advanced()->attachments()->get("users/1", "big-file");
                $this->assertStringStartsWith("A:10", $attachment->getDetails()->getChangeVector());
                $this->assertEquals("big-file", $attachment->getDetails()->getName());
                $this->assertEquals("zKHiLyLNRBZti9DYbzuqZ/EDWAFMgOXB+SwKvjPAINk=", $attachment->getDetails()->getHash());
                $this->assertEquals(999 * 1024, $attachment->getDetails()->getSize());
                $this->assertTrue(self::sequence(999 * 1024) === $attachment->getData());
            } finally {
                $session->close();
            }

            $store->operations()->send(new DeleteAttachmentOperation("users/1", "file1"));
            $this->assertAttachmentCount($store, 2, 3, 3);

            $store->operations()->send(new DeleteAttachmentOperation("users/2", "file2"));
            $this->assertAttachmentCount($store, 2, 2, 3);

            $store->operations()->send(new DeleteAttachmentOperation("users/3", "file3"));
            $this->assertAttachmentCount($store, 1, 1, 3);

            $store->operations()->send(new DeleteAttachmentOperation("users/1", "big-file"));
            $this->assertAttachmentCount($store, 0, 0, 3);

            for ($i = 1; $i <= 3; $i++) {
                $session = $store->openSession();
                try {
                    $user = $session->load(User::class, "users/" . $i);
                    $metadata = $session->advanced()->getMetadataFor($user);
                    $this->assertFalse($metadata->containsKey(DocumentsMetadata::FLAGS));
                    $this->assertFalse($metadata->containsKey(DocumentsMetadata::ATTACHMENTS));
                } finally {
                    $session->close();
                }
            }
        } finally {
            $store->close();
        }
    }

    public function testCanPatchWithoutConflictsOnAttachments(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");
            $store->operations()->send(new PutAttachmentOperation("users/1", "profile", self::bytes([1, 2, 3]), "image/png"));

            $patch = new PatchRequest();
            $patch->setScript("this.lastName = args.newUser.lastName;");
            $patch->setValues(["newUser" => ["lastName" => "Yitzchaki"]]);
            $store->operations()->send(new PatchOperation("users/1", null, $patch));

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $this->assertEquals("Yitzchaki", $user->getLastName());

                $metadata = $session->advanced()->getMetadataFor($user);
                $this->assertEquals("HasAttachments", $metadata->get(DocumentsMetadata::FLAGS));
                $attachments = $metadata->get(DocumentsMetadata::ATTACHMENTS);
                $this->assertCount(1, $attachments);
                $this->assertEquals("profile", $attachments[0]["Name"]);
                $this->assertEquals(self::HASH_1_2_3, $attachments[0]["Hash"]);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DoesNotPerformAssertions]
    public function testPutAttachmentAndModifyDocument(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3]), "image/png"));

            $session = $store->openSession();
            try {
                $user = $session->load(User::class, "users/1");
                $user->setLastName("Yitzchaki");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DoesNotPerformAssertions]
    public function testPutAttachmentThanEvictAndModifyDocumentInTheSameSession(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users/1");
                $session->saveChanges();

                $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3]), "image/png"));

                $session->advanced()->evict($user);
                $user = $session->load(User::class, "users/1");
                $user->setLastName("Yitzchaki");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DoesNotPerformAssertions]
    public function testPutAttachmentAndModifyDocumentInTheSameSession(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users/1");
                $session->saveChanges();

                $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3]), "image/png"));

                $user = $session->load(User::class, "users/1");
                $user->setLastName("Yitzchaki");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    #[DoesNotPerformAssertions]
    public function testPutAttachmentAndModifyDocumentInTheSameSession_WithoutAnotherLoad(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Fitzchak");
                $session->store($user, "users/1");
                $session->saveChanges();

                $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3]), "image/png"));

                $user->setLastName("Yitzchaki");
                $session->saveChanges();
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testOverwriteAttachmentWithStreamOnly(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3]), "image/png"));
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", self::bytes([1, 2, 3, 4, 5]), "image/png"));

            $this->assertSingleAttachmentInMetadata($store, "Profile", self::HASH_1_TO_5, 5, "image/png");
            $this->assertAttachmentCount($store, 1);
        } finally {
            $store->close();
        }
    }

    public function testPutSameAttachmentTwiceDifferentContentType(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $stream = self::memoryStream(self::bytes([1, 2, 3]));
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", $stream, "image/png"));
            $this->assertEquals(3, ftell($stream));

            rewind($stream);
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", $stream, "image/jpeg"));

            $this->assertSingleAttachmentInMetadata($store, "Profile", self::HASH_1_2_3, 3, "image/jpeg");
            $this->assertAttachmentCount($store, 1);
        } finally {
            $store->close();
        }
    }

    public function testPutSameAttachmentTwice_AlsoMakeSureThatTheStreamIsNotDisposedAfterCallingPutAttachment(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $stream = self::memoryStream(self::bytes([1, 2, 3]));
            $result = $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", $stream, "IMAGE/png"));
            $this->assertStringStartsWith("A:2", $result->getChangeVector());
            $this->assertEquals("Profile", $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("IMAGE/png", $result->getContentType());
            $this->assertEquals(self::HASH_1_2_3, $result->getHash());
            $this->assertEquals(3, $result->getSize());
            $this->assertEquals(3, ftell($stream));

            rewind($stream);
            $result = $store->operations()->send(new PutAttachmentOperation("users/1", "PROFILE", $stream, "image/PNG"));
            $this->assertStringStartsWith("A:4", $result->getChangeVector());
            $this->assertEquals("PROFILE", $result->getName());
            $this->assertEquals("users/1", $result->getDocumentId());
            $this->assertEquals("image/PNG", $result->getContentType());
            $this->assertEquals(self::HASH_1_2_3, $result->getHash());
            $this->assertEquals(3, $result->getSize());

            $this->assertSingleAttachmentInMetadata($store, "PROFILE", self::HASH_1_2_3, 3, "image/PNG");
            $this->assertAttachmentCount($store, 1);
        } finally {
            $store->close();
        }
    }

    public function testThrowNotReadableStream(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $stream = self::memoryStream(self::bytes([1, 2, 3]));
            fclose($stream);

            $this->expectException(IllegalStateException::class);
            $this->expectExceptionMessage("Cannot put an attachment with a not readable stream. Make sure that the specified stream is readable and was not disposed.");
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", $stream, "image/png"));
        } finally {
            $store->close();
        }
    }

    public function testThrowIfStreamWithPositionNotZero(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $this->storeUser($store, "users/1");

            $stream = self::memoryStream(self::bytes([1, 2, 3]));
            fseek($stream, 2);

            $this->expectException(IllegalStateException::class);
            $this->expectExceptionMessage("Cannot put an attachment with a stream that have position which isn't zero (The position is: 2) since this is most of the time not intended and it is a common mistake.");
            $store->operations()->send(new PutAttachmentOperation("users/1", "Profile", $stream, "image/jpeg"));
        } finally {
            $store->close();
        }
    }

    public function testAttachmentStreamWithoutLengthWillWork_UnencryptedDatabase(): void
    {
        $store = $this->getDocumentStore(self::DATABASE);
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("HR");
                $session->store($company, "companies/1");

                $session->advanced()->attachments()->store($company, "file0", self::memoryStream("123"));
                $session->saveChanges();

                $this->assertCount(1, $session->advanced()->attachments()->getNames($company));

                $attachment = $session->advanced()->attachments()->get($company, "file0");
                $this->assertNotNull($attachment);
                $this->assertEquals("file0", $attachment->getDetails()->getName());
                $this->assertEquals("123", $attachment->getData());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public static function assertAttachmentCount(DocumentStoreInterface $store, int $uniqueAttachmentCount, ?int $attachmentCount = null, int $documentsCount = 1): void
    {
        $statistics = $store->maintenance()->send(new GetStatisticsOperation());
        self::assertEquals($documentsCount, $statistics->getCountOfDocuments());
        self::assertEquals(0, $statistics->getCountOfRevisionDocuments());
        self::assertEquals($attachmentCount ?? $uniqueAttachmentCount, $statistics->getCountOfAttachments());
        self::assertEquals($uniqueAttachmentCount, $statistics->getCountOfUniqueAttachments());
    }

    private function assertSingleAttachmentInMetadata(DocumentStoreInterface $store, string $name, string $hash, int $size, string $contentType): void
    {
        $session = $store->openSession();
        try {
            $user = $session->load(User::class, "users/1");
            $metadata = $session->advanced()->getMetadataFor($user);
            $this->assertEquals("HasAttachments", $metadata->get(DocumentsMetadata::FLAGS));
            $attachments = $metadata->get(DocumentsMetadata::ATTACHMENTS);
            $this->assertCount(1, $attachments);
            $this->assertEquals($name, $attachments[0]["Name"]);
            $this->assertEquals($hash, $attachments[0]["Hash"]);
            $this->assertEquals($size, $attachments[0]["Size"]);
            $this->assertEquals($contentType, $attachments[0]["ContentType"]);
        } finally {
            $session->close();
        }
    }

    private function storeUser(DocumentStoreInterface $store, string $id, string $name = "Fitzchak"): void
    {
        $session = $store->openSession();
        try {
            $user = new User();
            $user->setName($name);
            $session->store($user, $id);
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }

    private static function bytes(array $values): string
    {
        return implode(array_map("chr", $values));
    }

    private static function sequence(int $count): string
    {
        return implode(array_map(fn(int $i) => chr($i % 256), range(1, $count)));
    }

    /** @return resource */
    private static function memoryStream(string $content)
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        return $stream;
    }
}
