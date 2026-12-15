<?php

namespace tests\RavenDB\Test\MailingList\ThorTimeRange;

use DateTimeInterface;

class Period2 extends TimeRange
{
    private string $id;
    private string $state;

    public function __construct(string $id, DateTimeInterface $start, DateTimeInterface $end, string $state)
    {
        parent::__construct($start, $end);
        $this->id = $id;
        $this->state = $state;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getState(): string
    {
        return $this->state;
    }
}
