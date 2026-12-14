<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\PutDocumentCommand;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class RavenDB_5968Test extends RemoteTestBase
{
    public function testEtagNullShouldOverrideDocument(): void
    {
        $store = $this->getDocumentStore("t15_5968");
        try {
            foreach (["name1", "name2"] as $name) {
                $session = $store->openSession();
                try {
                    $user = new User();
                    $user->setName($name);
                    $session->store($user, "users/1", null);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }
            }

            $session = $store->openSession();
            try {
                $this->assertEquals("name2", $session->load(User::class, "users/1")->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testEtagNullShouldOverrideDocumentPut(): void
    {
        $store = $this->getDocumentStore("t15_5968");
        try {
            $store->getRequestExecutor()->execute(new PutDocumentCommand("users/1", null, ["name" => "Value1"]));
            $store->getRequestExecutor()->execute(new PutDocumentCommand("users/1", null, ["name" => "Value2"]));

            $session = $store->openSession();
            try {
                $this->assertEquals("Value2", $session->load(User::class, "users/1")->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
