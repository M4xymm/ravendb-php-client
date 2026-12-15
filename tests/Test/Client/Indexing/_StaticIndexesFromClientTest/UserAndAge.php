<?php

namespace tests\RavenDB\Test\Client\Indexing\_StaticIndexesFromClientTest;

class UserAndAge
{
    public ?string $id = null;
    public ?string $name = null;
    public ?int $age = null;

    public static function create(string $name, int $age): UserAndAge
    {
        $user = new UserAndAge();
        $user->name = $name;
        $user->age = $age;
        return $user;
    }
}
