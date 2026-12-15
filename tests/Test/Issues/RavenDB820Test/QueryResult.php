<?php

namespace tests\RavenDB\Test\Issues\RavenDB820Test;

class QueryResult
{
    private ?string $query = null;

    public function getQuery(): ?string
    {
        return $this->query;
    }

    public function setQuery(?string $query): void
    {
        $this->query = $query;
    }
}
