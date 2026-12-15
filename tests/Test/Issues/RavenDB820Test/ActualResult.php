<?php

namespace tests\RavenDB\Test\Issues\RavenDB820Test;

class ActualResult
{
    private ?array $query = null;

    public function getQuery(): ?array
    {
        return $this->query;
    }

    public function setQuery(?array $query): void
    {
        $this->query = $query;
    }
}
