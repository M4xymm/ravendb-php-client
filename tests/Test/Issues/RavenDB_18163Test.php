<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\Revisions\ConfigureRevisionsOperation;
use RavenDB\Documents\Operations\Revisions\RevisionsCollectionConfiguration;
use RavenDB\Documents\Operations\Revisions\RevisionsConfiguration;
use RavenDB\Documents\Session\DocumentSessionInterface;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

class RavenDB_18163Test extends RemoteTestBase
{
    public function testCreatingARevisionManuallyAfterEnablingRevisionsForAnyCollection(): void
    {
        $store = $this->getDocumentStore('revisions_18163');
        try {
            $this->configureRevisionsForOrders($store);
            $companyId = $this->storeCompany($store);

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, $companyId);
                $this->assertCount(0, $session->advanced()->revisions()->getFor(Company::class, $companyId));

                $session->advanced()->revisions()->forceRevisionCreationFor($company);
                $session->saveChanges();

                $this->assertCount(1, $session->advanced()->revisions()->getFor(Company::class, $companyId));
            } finally {
                $session->close();
            }

            $this->assertHasRevisionsFlag($store, $companyId);
        } finally {
            $store->close();
        }
    }

    public function testCreatingARevisionManuallyAfterEnablingRevisionsForAnyCollectionSameSession(): void
    {
        $store = $this->getDocumentStore('revisions_18163');
        try {
            $this->configureRevisionsForOrders($store);

            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName('HR');
                $session->store($company);
                $session->saveChanges();
                $companyId = $company->getId();

                $this->assertCount(0, $session->advanced()->revisions()->getFor(Company::class, $companyId));
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $company = $session->load(Company::class, $companyId);
                $company->setName('HR V2');
                $session->advanced()->revisions()->forceRevisionCreationFor($company);
                $session->saveChanges();

                $this->assertCount(1, $session->advanced()->revisions()->getFor(Company::class, $companyId));
            } finally {
                $session->close();
            }

            $this->assertHasRevisionsFlag($store, $companyId);
        } finally {
            $store->close();
        }
    }

    public function testCreatingARevisionManuallyAfterEnablingRevisionsForAnyCollectionWhenRevisionIsBlocked(): void
    {
        $store = $this->getDocumentStore('revisions_18163');
        try {
            $this->configureRevisionsForOrders($store);

            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName('HR');
                $session->store($company);
                $session->saveChanges();

                $this->assertCount(0, $session->advanced()->revisions()->getFor(Company::class, $company->getId()));

                $this->forceRevisionAndAssertCount($session, $company, 1);
                $this->forceRevisionAndAssertCount($session, $company, 1);

                $metadata = $session->advanced()->getMetadataFor($company);
                $this->assertEquals('HasRevisions', $metadata->get(DocumentsMetadata::FLAGS));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function configureRevisionsForOrders(DocumentStoreInterface $store): void
    {
        $ordersConfiguration = new RevisionsCollectionConfiguration();
        $ordersConfiguration->setPurgeOnDelete(true);

        $configuration = new RevisionsConfiguration();
        $configuration->setCollections(['Orders' => $ordersConfiguration]);

        $store->maintenance()->send(new ConfigureRevisionsOperation($configuration));
    }

    private function storeCompany(DocumentStoreInterface $store): string
    {
        $session = $store->openSession();
        try {
            $company = new Company();
            $company->setName('HR');
            $session->store($company);
            $session->saveChanges();

            return $company->getId();
        } finally {
            $session->close();
        }
    }

    private function forceRevisionAndAssertCount(DocumentSessionInterface $session, Company $company, int $expectedCount): void
    {
        $session->advanced()->revisions()->forceRevisionCreationFor($company);
        $session->saveChanges();

        $this->assertCount($expectedCount, $session->advanced()->revisions()->getFor(Company::class, $company->getId()));
    }

    private function assertHasRevisionsFlag(DocumentStoreInterface $store, string $companyId): void
    {
        $session = $store->openSession();
        try {
            $company = $session->load(Company::class, $companyId);
            $metadata = $session->advanced()->getMetadataFor($company);

            $this->assertEquals('HasRevisions', $metadata->get(DocumentsMetadata::FLAGS));
        } finally {
            $session->close();
        }
    }
}
