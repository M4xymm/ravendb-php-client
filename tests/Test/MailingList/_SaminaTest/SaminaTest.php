<?php

namespace tests\RavenDB\Test\MailingList\_SaminaTest;

use RavenDB\Constants\DocumentsIndexingFields;
use tests\RavenDB\RemoteTestBase;

class SaminaTest extends RemoteTestBase
{
    public function testCanSearchWithFilters(): void
    {
        $property = new Property();
        $property->id = bin2hex(random_bytes(16));
        $property->name = "Property Name";
        $property->bedroomCount = 3;

        $catalog = new Catalog();
        $catalog->id = bin2hex(random_bytes(16));
        $catalog->type = "Waterfront";
        $catalog->propertyId = $property->id;

        $store = $this->getDocumentStore("t17b_samina");
        try {
            $session = $store->openSession();
            try {
                $session->store($property);
                $session->store($catalog);
                $session->saveChanges();

                $catalogs = $session->advanced()->documentQuery(Catalog::class)
                    ->waitForNonStaleResults()
                    ->whereEquals("type", "Waterfront")
                    ->toList();

                $properties = $session->advanced()->documentQuery(Property::class);
                $properties->openSubclause();
                $first = true;
                foreach ($catalogs as $c) {
                    if (!$first) {
                        $properties->orElse();
                    }
                    $properties->whereEquals(DocumentsIndexingFields::DOCUMENT_ID_FIELD_NAME, $c->propertyId);
                    $first = false;
                }
                $properties->closeSubclause();

                $refinedProperties = $properties->andAlso()->whereGreaterThanOrEqual("bedroomCount", "2")->toList();

                $this->assertNotEmpty($refinedProperties);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
