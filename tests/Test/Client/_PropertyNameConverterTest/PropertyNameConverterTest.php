<?php

namespace tests\RavenDB\Test\Client\_PropertyNameConverterTest;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\DocumentStore;
use ReflectionProperty;
use tests\RavenDB\RemoteTestBase;

class PropertyNameConverterTest extends RemoteTestBase
{
    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()->setPropertyNameConverter(
            fn(ReflectionProperty $property) => ucfirst($property->getName())
        );
    }

    public function testStoresAndLoadsEntityWithConvertedPropertyNames(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $person = new Person();
                $person->setFirstName('John');
                $person->setLastName('Doe');
                $session->store($person, 'people/1');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $person = $session->load(Person::class, 'people/1');
                $this->assertSame('people/1', $person->getId());
                $this->assertSame('John', $person->getFirstName());
                $this->assertSame('Doe', $person->getLastName());

                $person->setLastName('Smith');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $command = GetDocumentsCommand::forSingleDocument('people/1', null, false);
            $store->getRequestExecutor()->execute($command);
            $json = $command->getResult()->getResults()[0];

            $this->assertSame('John', $json['FirstName']);
            $this->assertSame('Smith', $json['LastName']);
            $this->assertArrayNotHasKey('firstName', $json);
            $this->assertArrayNotHasKey('lastName', $json);
            $this->assertArrayNotHasKey('id', $json);
            $this->assertArrayNotHasKey('Id', $json);
        } finally {
            $store->close();
        }
    }

    public function testQueriesAndProjectsConvertedFields(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $person = new Person();
                $person->setFirstName('John');
                $person->setLastName('Doe');
                $session->store($person, 'people/1');
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $people = $session->query(Person::class)
                    ->whereEquals('FirstName', 'John')
                    ->waitForNonStaleResults()
                    ->toList();

                $this->assertCount(1, $people);
                $this->assertSame('people/1', $people[0]->getId());
                $this->assertSame('Doe', $people[0]->getLastName());

                $projections = $session->query(Person::class)
                    ->whereEquals('Id', 'people/1')
                    ->selectFields(PersonFirstName::class)
                    ->toList();

                $this->assertCount(1, $projections);
                $this->assertSame('John', $projections[0]->getFirstName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
