<?php

namespace tests\RavenDB\Test\Issues\RavenDB_9609Test;

use tests\RavenDB\Infrastructure\Orders\Company;
use tests\RavenDB\Infrastructure\Orders\Contact;
use tests\RavenDB\RemoteTestBase;

class RavenDB_9609Test extends RemoteTestBase
{
    public function testShouldPutProjectedFieldsIntoSelect(): void
    {
        $store = $this->getDocumentStore("t18_9609");
        try {
            (new Companies_ByContact())->execute($store);

            $session = $store->openSession();
            try {
                $contact = new Contact();
                $contact->setName("a");
                $company = new Company();
                $company->setPhone("1");
                $company->setContact($contact);
                $session->store($company);
                $session->saveChanges();

                $query = $session->advanced()->documentQuery(Company::class, Companies_ByContact::class)
                    ->selectFields(ContactDetails::class)
                    ->waitForNonStaleResults();

                $this->assertEquals("from index 'Companies/ByContact' select name, phone", $query->getIndexQuery()->getQuery());

                $results = $query->toList();
                $this->assertCount(1, $results);
                $this->assertEquals("1", $results[0]->getPhone());
                $this->assertEquals("a", $results[0]->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
