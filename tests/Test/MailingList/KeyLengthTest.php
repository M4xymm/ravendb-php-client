<?php

namespace tests\RavenDB\Test\MailingList;

use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class KeyLengthTest extends RemoteTestBase
{
    public function testDifferentKeysWithTheSameFirst127CharactersAreDifferent(): void
    {
        $identicalPrefix = str_repeat('x', 127);
        $aId = $identicalPrefix . 'a';
        $bId = $identicalPrefix . 'b';

        $store = $this->getDocumentStore('t19_key_length');
        try {
            foreach ([$aId => 'a', $bId => 'b'] as $id => $name) {
                $session = $store->openSession();
                try {
                    $user = new User();
                    $user->setId($id);
                    $user->setName($name);
                    $session->store($user);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }
            }

            $session = $store->openSession();
            try {
                $this->assertEquals('a', $session->load(User::class, $aId)->getName());
                $this->assertEquals('b', $session->load(User::class, $bId)->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
