<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

class User
{
    public ?string $id = null;
    public ?string $name = null;
    public array $resourceUserGroups = [];

    public static function create(string $id, string $name, array $resourceUserGroups): User
    {
        $entity = new User();
        $entity->id = $id;
        $entity->name = $name;
        $entity->resourceUserGroups = $resourceUserGroups;
        return $entity;
    }
}
