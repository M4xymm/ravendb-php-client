<?php

namespace tests\RavenDB\Test\Issues\RDoc_76Test;

use RavenDB\Documents\DocumentStore;
use tests\RavenDB\RemoteTestBase;

class RDoc_76DerivedTypesTest extends RemoteTestBase
{
    protected function customizeStore(DocumentStore &$store): void
    {
        $conventions = $store->getConventions();
        $conventions->registerIdConvention(Bedroom::class, fn(string $dbName, Bedroom $r) => "b/" . $r->getSth());
        $conventions->registerIdConvention(Guestroom::class, fn(string $dbName, Guestroom $r) => "gr/" . $r->getSth());
        $conventions->registerIdConvention(Room::class, fn(string $dbName, Room $r) => "r/" . $r->getSth());
        $conventions->registerIdConvention(Kitchen::class, fn(string $dbName, Kitchen $r) => "k/" . $r->getSth());
        $conventions->registerIdConvention(MasterBedroom::class, fn(string $dbName, MasterBedroom $r) => "mb/" . $r->getSth());
    }

    public function testRegisterIdConventionShouldWorkProperlyForDerivedTypes(): void
    {
        $store = $this->getDocumentStore('t19_id_convention_derived_types');
        try {
            $session = $store->openSession();
            try {
                $session->store(new MasterBedroom("1"));
                $session->store(new Guestroom("2"));
                $session->store(new Bedroom("3"));
                $session->store(new Room("4"));
                $session->store(new Kitchen("5"));
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $this->assertInstanceOf(MasterBedroom::class, $session->load(MasterBedroom::class, "mb/1"));
                $this->assertInstanceOf(Guestroom::class, $session->load(Guestroom::class, "gr/2"));
                $this->assertInstanceOf(Bedroom::class, $session->load(Bedroom::class, "b/3"));
                $this->assertInstanceOf(Room::class, $session->load(Room::class, "r/4"));
                $this->assertInstanceOf(Kitchen::class, $session->load(Kitchen::class, "k/5"));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
