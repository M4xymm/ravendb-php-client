<?php

namespace tests\RavenDB\Test\MailingList\_EtagIssueTest;

class Relation
{
    public ?string $type = null;
    public ?string $subType = null;
    public ?Profile $to = null;
    public string $status = "Active";

    public static function create(string $type, Profile $to): Relation
    {
        $relation = new Relation();
        $relation->type = $type;
        $relation->to = $to;
        return $relation;
    }
}
