<?php

namespace tests\RavenDB\Test\Issues\RavenDB_4607Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_4607Test extends RemoteTestBase
{
    public function testCanChangeObjectToDouble(): void
    {
        $store = $this->getDocumentStore("t15_4607");
        try {
            $session = $store->openSession();
            try {
                $address = new Address();
                $address->line1 = "";
                $session->store($address, "address");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $address = $session->load(Address::class, "address");
                $address->line1 = 1.5;
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(1.5, $session->load(Address::class, "address")->line1);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testCanChangeNestedObjectToDouble(): void
    {
        $store = $this->getDocumentStore("t15_4607");
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->address = new Address();
                $company->address->line1 = "1.5";
                $session->store($company, "company");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "company");
                $company->address->line1 = 1.5;
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertEquals(1.5, $session->load(Company::class, "company")->address->line1);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
