<?php

namespace tests\RavenDB\Test\Issues\RavenDB_10566Test;

class Item
{
    private array $items = [];

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): void
    {
        $this->items = $items;
    }
}
