<?php

namespace tests\RavenDB\Test\MailingList\_Stacey2Test;

class Bridge
{
    private ?array $aggregates = null;

    public function getAggregates(): ?array
    {
        return $this->aggregates;
    }

    public function setAggregates(?array $aggregates): void
    {
        $this->aggregates = $aggregates;
    }
}
