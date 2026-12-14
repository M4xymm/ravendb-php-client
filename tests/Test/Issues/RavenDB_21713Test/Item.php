<?php

namespace tests\RavenDB\Test\Issues\RavenDB_21713Test;

class Item
{
    private ?array $list = null;

    public function getList(): ?array
    {
        return $this->list;
    }

    public function setList(?array $list): void
    {
        $this->list = $list;
    }
}
