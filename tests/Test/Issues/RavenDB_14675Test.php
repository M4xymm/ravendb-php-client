<?php

namespace tests\RavenDB\Test\Issues;

use DateTime;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_14675Test extends RemoteTestBase
{
    public function testTimeSeriesNamesInMetadataShouldKeepOriginalCasing(): void
    {
        $store = $this->getDocumentStore("ts_d_14675_casing");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $session = $store->openSession();
            try {
                $session->store(new Company(), "companies/1-A");
                $session->timeSeriesFor("companies/1-A", "Temperature")
                        ->append(DateUtils::addMinutes($baseLine, 10), [17.5]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "companies/1-A");
                $this->assertEquals(["Temperature"], $session->advanced()->getTimeSeriesFor($company));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "companies/1-A");
                $company->setName("Hibernating Rhinos");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "companies/1-A");
                $this->assertEquals(["Temperature"], $session->advanced()->getTimeSeriesFor($company));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testTimeSeriesNamesInMetadataShouldKeepOriginalCasing2(): void
    {
        $store = $this->getDocumentStore("ts_d_14675_casing2");
        try {
            $baseLine = DateUtils::truncateDayOfMonth(new DateTime());

            $session = $store->openSession();
            try {
                $session->store(new Company(), "companies/1-A");
                $session->timeSeriesFor("companies/1-A", "Temperature")
                        ->append(DateUtils::addMinutes($baseLine, 10), 17.5);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "companies/1-A");
                $this->assertEquals(["Temperature"], $session->advanced()->getTimeSeriesFor($company));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->timeSeriesFor("companies/1-A", "HeartRate")
                        ->append(DateUtils::addHours($baseLine, 1), [67.2]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, "companies/1-A");
                $this->assertEquals(["HeartRate", "Temperature"], $session->advanced()->getTimeSeriesFor($company));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
