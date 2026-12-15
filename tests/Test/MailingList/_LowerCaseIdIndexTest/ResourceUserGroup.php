<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

class ResourceUserGroup
{
    public ?string $id = null;
    public ?string $name = null;
    public array $resourceGroups = [];
    public array $users = [];

    public static function create(string $id, string $name, array $resourceGroups, array $users): ResourceUserGroup
    {
        $entity = new ResourceUserGroup();
        $entity->id = $id;
        $entity->name = $name;
        $entity->resourceGroups = $resourceGroups;
        $entity->users = $users;
        return $entity;
    }
}
