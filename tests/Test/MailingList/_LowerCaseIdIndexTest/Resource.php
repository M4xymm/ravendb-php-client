<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

class Resource
{
    public ?string $id = null;
    public ?string $name = null;
    public array $resourceGroups = [];

    public static function create(string $id, string $name, array $resourceGroups): Resource
    {
        $entity = new Resource();
        $entity->id = $id;
        $entity->name = $name;
        $entity->resourceGroups = $resourceGroups;
        return $entity;
    }
}
