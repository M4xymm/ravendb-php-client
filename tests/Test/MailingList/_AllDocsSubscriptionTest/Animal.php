<?php

namespace tests\RavenDB\Test\MailingList\_AllDocsSubscriptionTest;

class Animal
{
    private ?string $name = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }
}
