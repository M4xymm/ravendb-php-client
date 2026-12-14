<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4041Test;

class Customer
{
    public ?string $id = null;
    public ?string $name = null;
    public ?string $address = null;

    public static function create(string $name, string $address): Customer
    {
        $customer = new Customer();
        $customer->name = $name;
        $customer->address = $address;
        return $customer;
    }
}
