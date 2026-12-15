<?php

namespace tests\RavenDB\Test\MailingList\_EtagIssueTest;

class Profile
{
    public ?string $id = null;
    public ?string $name = null;
    public ?string $slug = null;
    public array $relations = [];

    public static function create(string $id, ?string $name = null): static
    {
        $profile = new static();
        $profile->id = $id;
        $profile->name = $name;
        return $profile;
    }
}
