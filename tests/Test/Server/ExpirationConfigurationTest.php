<?php

namespace tests\RavenDB\Test\Server;

use RavenDB\Documents\Operations\Expiration\ConfigureExpirationOperation;
use RavenDB\Documents\Operations\Expiration\ConfigureExpirationOperationResult;
use RavenDB\Documents\Operations\Expiration\ExpirationConfiguration;
use RavenDB\ServerWide\GetDatabaseRecordOperation;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class ExpirationConfigurationTest extends RemoteTestBase
{
    public function testCanSetupExpiration(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailableForV6($this);

        $store = $this->getDocumentStore();
        try {
            $expirationConfiguration = new ExpirationConfiguration();
            $expirationConfiguration->setDeleteFrequencyInSec(5);
            $expirationConfiguration->setDisabled(false);
            $configureExpirationOperation = new ConfigureExpirationOperation($expirationConfiguration);

            /** @var ConfigureExpirationOperationResult $expirationOperationResult */
            $expirationOperationResult = $store->maintenance()->send($configureExpirationOperation);

            $this->assertNotNull($expirationOperationResult->getRaftCommandIndex());
        } finally {
            $store->close();
        }
    }

    public function testCanPostAndGetDocumentsExpiration(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailableForV6($this);

        $store = $this->getDocumentStore('t19_post_and_get_expiration');
        try {
            $expirationConfiguration = new ExpirationConfiguration();
            $expirationConfiguration->setDeleteFrequencyInSec(60);
            $expirationConfiguration->setDisabled(false);
            $store->maintenance()->send(new ConfigureExpirationOperation($expirationConfiguration));

            $record = $store->maintenance()->server()->send(new GetDatabaseRecordOperation($store->getDatabase()));
            $expiration = $record->getExpiration();

            $this->assertNotNull($expiration);
            $this->assertEquals(60, $expiration->getDeleteFrequencyInSec());
            $this->assertFalse($expiration->isDisabled());
        } finally {
            $store->close();
        }
    }
}
