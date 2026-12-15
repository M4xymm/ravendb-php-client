<?php

namespace tests\RavenDB\Test\Issues\_RDoc_60Test;

class Order
{
    private ?string $id = null;
    private ?array $lineItems = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function getLineItems(): ?array
    {
        return $this->lineItems;
    }

    public function setLineItems(?array $lineItems): void
    {
        $this->lineItems = $lineItems;
    }
}
