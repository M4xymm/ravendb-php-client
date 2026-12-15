<?php

namespace tests\RavenDB\Test\Issues\IAsyncDocumentSessionExtensionsTest;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\RemoteTestBase;

class IAsyncDocumentSessionExtensionsTest extends RemoteTestBase
{
    private const MAX_PAGE_SIZE = 2147483647;

    public function testCanStreamWithSkip(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->storeUsers($store, 10);

            $count = 0;
            $session = $store->openSession();
            try {
                foreach ($session->advanced()->streamStartingWith(User::class, 'users/', null, 6, 10) as $result) {
                    $count++;
                    $this->assertInstanceOf(User::class, $result->getDocument());
                }
            } finally {
                $session->close();
            }
            $this->assertEquals(4, $count);
        } finally {
            $store->close();
        }
    }

    public function testCanStreamStartWith(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->storeUsers($store, 10);

            $count = 0;
            $previousId = '';
            $session = $store->openSession();
            try {
                foreach ($session->advanced()->streamStartingWith(User::class, 'users/') as $result) {
                    $count++;
                    $this->assertLessThan(0, strcasecmp($previousId, $result->getId()));
                    $previousId = $result->getId();
                    $this->assertInstanceOf(User::class, $result->getDocument());
                }
            } finally {
                $session->close();
            }
            $this->assertEquals(10, $count);
        } finally {
            $store->close();
        }
    }

    public function testCanStreamStartWithAndStartAfter(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), 'users/1');
                $session->store(new User(), 'users/3');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(2, $this->getStreamCount($session, 'users/0'));
                $this->assertEquals(1, $this->getStreamCount($session, 'users/1'));
                $this->assertEquals(1, $this->getStreamCount($session, 'users/2'));
                $this->assertEquals(0, $this->getStreamCount($session, 'users/3'));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanStreamStartWithAsync2(): void
    {
        $store = $this->getDocumentStore("t17a_stream_start_with_command");
        try {
            $this->storeUsers($store, 100);

            $results = $this->getDocuments($store, GetDocumentsCommand::withStartWith("users/", null, null, null, 0, self::MAX_PAGE_SIZE, false));

            $this->assertCount(100, $results);
            $this->assertSortedByDocumentId($results);
        } finally {
            $store->close();
        }
    }

    public function testCanStreamWithSkipAsync2(): void
    {
        $store = $this->getDocumentStore("t17a_stream_skip_command");
        try {
            $this->storeUsers($store, 100);

            $results = $this->getDocuments($store, GetDocumentsCommand::withStartWith("users/", null, null, null, 6, self::MAX_PAGE_SIZE, false));

            $this->assertCount(94, $results);
            $this->assertSortedByDocumentId($results);
        } finally {
            $store->close();
        }
    }

    public function testCanStreamByLastModifiedOrderAsync(): void
    {
        $store = $this->getDocumentStore("t17a_stream_last_modified");
        try {
            $this->storeUsers($store, 10);

            $lastModified = [];
            $session = $store->openSession();
            try {
                foreach ($session->advanced()->streamStartingWith(User::class, "") as $result) {
                    $lastModified[] = $result->getMetadata()->get(DocumentsMetadata::LAST_MODIFIED);
                    $this->assertInstanceOf(User::class, $result->getDocument());
                }
            } finally {
                $session->close();
            }

            $this->assertCount(11, $lastModified);
            $this->assertSortedDescending($lastModified);
        } finally {
            $store->close();
        }
    }

    public function testCanStreamByLastModifiedOrderAsync2(): void
    {
        $store = $this->getDocumentStore("t17a_stream_last_modified_command");
        try {
            $this->storeUsers($store, 100);

            $results = $this->getDocuments($store, GetDocumentsCommand::withStartAndPageSize(0, self::MAX_PAGE_SIZE));

            $this->assertCount(101, $results);
            $this->assertSortedDescending(array_map(fn(array $document) => $document["@metadata"][DocumentsMetadata::LAST_MODIFIED], $results));
        } finally {
            $store->close();
        }
    }

    public function testCanStreamStartWithAndStartAfter2(): void
    {
        $store = $this->getDocumentStore("t17a_stream_start_after_command");
        try {
            $this->storeUsers($store, 100, true);

            $results = $this->getDocuments($store, GetDocumentsCommand::withStartWith("users/", "users/95", null, null, 0, self::MAX_PAGE_SIZE, false));

            $this->assertCount(4, $results);
        } finally {
            $store->close();
        }
    }

    private function getDocuments(DocumentStoreInterface $store, GetDocumentsCommand $command): array
    {
        $store->getRequestExecutor()->execute($command);

        return $command->getResult()->getResults();
    }

    private function assertSortedByDocumentId(array $documents): void
    {
        $previousId = "";
        foreach ($documents as $document) {
            $id = $document["@metadata"][DocumentsMetadata::ID];
            $this->assertLessThan(0, strcasecmp($previousId, $id));
            $previousId = $id;
        }
    }

    private function assertSortedDescending(array $lastModified): void
    {
        for ($i = 1; $i < count($lastModified); $i++) {
            $this->assertGreaterThanOrEqual(0, strcmp($lastModified[$i - 1], $lastModified[$i]));
        }
    }

    private function getStreamCount(DocumentSessionInterface $session, string $startAfter): int
    {
        return iterator_count($session->advanced()->streamStartingWith(User::class, 'users/', startAfter: $startAfter));
    }

    private function storeUsers(DocumentStoreInterface $store, int $count, bool $withIds = false): void
    {
        $session = $store->openSession();
        try {
            for ($i = 0; $i < $count; $i++) {
                $user = new User();
                $user->setName('Geralt of Rivia ' . $i);
                $user->setDescription("If I'm to choose between one evil and another, I'd rather not choose at all.");
                $session->store($user, $withIds ? 'users/' . $i : null);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
