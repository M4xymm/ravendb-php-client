<?php

namespace tests\RavenDB\Test\Client\Streaming;

use RavenDB\ServerWide\Commands\GetRawStreamResultCommand;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class DocumentStreamingTest extends RemoteTestBase
{
    public function testCanStreamDocumentsStartingWith(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                for ($i = 0; $i < 200; $i++) {
                    $session->store(new User());
                }
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $count = 0;
            $session = $store->openSession();
            try {
                foreach ($session->advanced()->streamStartingWith(User::class, 'users/') as $result) {
                    $count++;
                    $this->assertInstanceOf(User::class, $result->getDocument());
                }
            } finally {
                $session->close();
            }
            $this->assertEquals(200, $count);
        } finally {
            $store->close();
        }
    }

    public function testCanGetRawStreamResult(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), 'users/1');
                $session->store(new User(), 'users/2');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $command = new GetRawStreamResultCommand('databases/' . $store->getDatabase() . '/streams/docs?startsWith=users/');
            $store->getRequestExecutor()->execute($command);

            $content = stream_get_contents($command->getResult());
            $this->assertStringContainsString('users/1', $content);
            $this->assertStringContainsString('users/2', $content);
        } finally {
            $store->close();
        }
    }
}
