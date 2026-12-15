<?php

namespace tests\RavenDB\Test\MailingList\_LowerCaseIdIndexTest;

class ResourceGroup
{
    public ?string $id = null;
    public ?string $name = null;
    public array $resources = [];
    public array $resourceUserGroups = [];

    public static function create(string $id, string $name, array $resources, array $resourceUserGroups): ResourceGroup
    {
        $entity = new ResourceGroup();
        $entity->id = $id;
        $entity->name = $name;
        $entity->resources = $resources;
        $entity->resourceUserGroups = $resourceUserGroups;
        return $entity;
    }
}
