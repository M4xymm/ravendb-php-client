<?php

namespace tests\RavenDB\Test\MailingList\ThorTimeRange;

use DateTimeInterface;

class TimeRange
{
    private DateTimeInterface $start;
    private DateTimeInterface $end;

    protected function __construct(DateTimeInterface $start, DateTimeInterface $end)
    {
        $this->start = $start;
        $this->end = $end;
    }

    public function getStart(): DateTimeInterface
    {
        return $this->start;
    }

    public function getEnd(): DateTimeInterface
    {
        return $this->end;
    }
}
