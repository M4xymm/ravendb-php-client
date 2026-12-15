<?php

namespace tests\RavenDB\Test\Querying\Includes\_IncludesTest;

class OrderWithCustomerIdString extends Order
{
    public function getCustomerIdString(): ?string
    {
        return $this->getCustomerId();
    }
}
