<?php

namespace tests\RavenDB\Test\MailingList\_SortOnNullableTest;

class SortOnNullableEntity
{
    public ?string $id = null;
    public ?string $text = null;
    public ?int $num = null;

    public static function create(string $text, ?int $num): SortOnNullableEntity
    {
        $entity = new SortOnNullableEntity();
        $entity->text = $text;
        $entity->num = $num;
        return $entity;
    }
}
