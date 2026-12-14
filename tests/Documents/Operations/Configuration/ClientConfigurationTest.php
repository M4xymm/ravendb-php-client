<?php

namespace tests\RavenDB\Documents\Operations\Configuration;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\Configuration\ClientConfiguration;
use RavenDB\Documents\Operations\Configuration\GetClientConfigurationOperation;
use RavenDB\Documents\Operations\Configuration\GetClientConfigurationResult;
use RavenDB\Documents\Operations\Configuration\PutClientConfigurationOperation;
use RavenDB\Http\LoadBalanceBehavior;
use RavenDB\Http\ReadBalanceBehavior;
use RavenDB\ServerWide\Operations\Configuration\GetServerWideClientConfigurationOperation;
use RavenDB\ServerWide\Operations\Configuration\PutServerWideClientConfigurationOperation;
use stdClass;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class ClientConfigurationTest extends RemoteTestBase
{
//    public function canSaveAndReadServerWideClientConfiguration(): void
//    {
//        $store = $this->getDocumentStore();
//        try {
//            $configurationToSave = new ClientConfiguration();
//            $configurationToSave->setMaxNumberOfRequestsPerSession(80);
//            $configurationToSave->setReadBalanceBehavior(ReadBalanceBehavior::fastestNode());
//            $configurationToSave->setDisabled(true);
//            $configurationToSave->setLoadBalanceBehavior(LoadBalanceBehavior::none());
//            $configurationToSave->setLoadBalancerContextSeed(0);
//
//            $saveOperation = new PutServerWideClientConfigurationOperation($configurationToSave);
//
//            $store->maintenance().server()->send($saveOperation);
//
//            $operation = new GetServerWideClientConfigurationOperation();
//            /** @var ClientConfiguration  $newConfiguration */
//            $newConfiguration = $store->maintenance()->server()->send($operation);
//
//            assertThat(newConfiguration)
//                    .isNotNull();
//
//            assertThat(newConfiguration.isDisabled())
//                    .isTrue();
//
//            assertThat(newConfiguration.getMaxNumberOfRequestsPerSession())
//                    .isEqualTo(80);
//
//            assertThat(newConfiguration.getLoadBalancerContextSeed())
//                    .isEqualTo(0);
//
//            assertThat(newConfiguration.getLoadBalanceBehavior())
//                    .isEqualTo(LoadBalanceBehavior.NONE);
//
//            assertThat(newConfiguration.getReadBalanceBehavior())
//                    .isEqualTo(ReadBalanceBehavior.FASTEST_NODE);
//        } finally {
//            $store->close();
//        }
//    }

    public function testCanHandleNoConfiguration(): void
    {
        $store = $this->getDocumentStore();
        try {
            $operation = new GetClientConfigurationOperation();
            /** @var GetClientConfigurationResult $result */
            $result = $store->maintenance()->send($operation);

            $this->assertNotNull($result->getEtag());
        } finally {
            $store->close();
        }
    }

    public function testCanSaveAndReadClientConfiguration(): void
    {
        $store = $this->getDocumentStore();
        try {

            $configurationToSave = new ClientConfiguration();
            $configurationToSave->setEtag(123);
            $configurationToSave->setMaxNumberOfRequestsPerSession(80);
            $configurationToSave->setReadBalanceBehavior(ReadBalanceBehavior::fastestNode());
            $configurationToSave->setDisabled(true);
            $configurationToSave->setLoadBalanceBehavior(LoadBalanceBehavior::useSessionContext());
            $configurationToSave->setLoadBalancerContextSeed(5);

            $saveOperation = new PutClientConfigurationOperation($configurationToSave);

            $store->maintenance()->send($saveOperation);

            $operation = new GetClientConfigurationOperation();
            /** @var GetClientConfigurationResult $result */
            $result = $store->maintenance()->send($operation);

            $this->assertNotNull($result->getEtag());

            $newConfiguration = $result->getConfiguration();

            $this->assertNotNull($newConfiguration);

            $this->assertTrue($newConfiguration->isDisabled());

            $this->assertEquals(80, $newConfiguration->getMaxNumberOfRequestsPerSession());

            $this->assertTrue($newConfiguration->getReadBalanceBehavior()->isFastestNode());

            $this->assertTrue($newConfiguration->getLoadBalanceBehavior()->isUseSessionContext());

            $this->assertEquals(5, $newConfiguration->getLoadBalancerContextSeed());
        } finally {
            $store->close();
        }
    }

    public function testChangeClientConfigurationForDatabase(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailable($this);

        $store = $this->getDocumentStore('client_configuration');
        try {
            $requestExecutor = $store->getRequestExecutor();

            $store->maintenance()->send(new PutClientConfigurationOperation(
                self::clientConfiguration(ReadBalanceBehavior::none(), LoadBalanceBehavior::none(), 0)
            ));
            self::forceClientConfigurationUpdate($store);

            $store->maintenance()->send(new PutClientConfigurationOperation(
                self::clientConfiguration(ReadBalanceBehavior::roundRobin(), LoadBalanceBehavior::useSessionContext(), 10)
            ));
            self::forceClientConfigurationUpdate($store);

            $this->assertTrue($store->getConventions()->getReadBalanceBehavior()->isNone());
            $this->assertTrue($store->getConventions()->getLoadBalanceBehavior()->isNone());
            $this->assertEquals(0, $store->getConventions()->getLoadBalancerContextSeed());
            $this->assertTrue($requestExecutor->getConventions()->getReadBalanceBehavior()->isRoundRobin());
            $this->assertTrue($requestExecutor->getConventions()->getLoadBalanceBehavior()->isUseSessionContext());
            $this->assertEquals(10, $requestExecutor->getConventions()->getLoadBalancerContextSeed());
        } finally {
            $store->close();
        }
    }

    public function testDatabaseClientConfigurationHasPrecedenceOverGlobal(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailable($this);

        $store = $this->getDocumentStore('client_configuration');
        try {
            $this->withServerWideClientConfigurationRestored($store, function () use ($store) {
                $requestExecutor = $store->getRequestExecutor();

                $store->maintenance()->send(new PutClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::roundRobin())));
                $store->maintenance()->server()->send(new PutServerWideClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::fastestNode())));
                self::forceClientConfigurationUpdate($store);

                $this->assertTrue($store->getConventions()->getReadBalanceBehavior()->isNone());
                $this->assertTrue($requestExecutor->getConventions()->getReadBalanceBehavior()->isRoundRobin());
            });
        } finally {
            $store->close();
        }
    }

    public function testChangeGloballyClientConfiguration(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailable($this);

        $store = $this->getDocumentStore('client_configuration');
        try {
            $this->withServerWideClientConfigurationRestored($store, function () use ($store) {
                $requestExecutor = $store->getRequestExecutor();

                $store->maintenance()->server()->send(new PutServerWideClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::none())));
                self::forceClientConfigurationUpdate($store);

                $store->maintenance()->server()->send(new PutServerWideClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::roundRobin())));
                self::forceClientConfigurationUpdate($store);

                $this->assertTrue($store->getConventions()->getReadBalanceBehavior()->isNone());
                $this->assertTrue($requestExecutor->getConventions()->getReadBalanceBehavior()->isRoundRobin());
            });
        } finally {
            $store->close();
        }
    }

    public function testRavenDB13737(): void
    {
        TestRunGuard::disableTestIfLicenseNotAvailable($this);

        $store = $this->getDocumentStore('client_configuration');
        try {
            $this->withServerWideClientConfigurationRestored($store, function () use ($store) {
                $testedStore = new DocumentStore($store->getUrls(), $store->getDatabase());
                $testedStore->initialize();
                try {
                    $store->maintenance()->send(new PutClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::roundRobin())));
                    $store->maintenance()->server()->send(new PutServerWideClientConfigurationOperation(self::clientConfiguration(ReadBalanceBehavior::fastestNode())));

                    $this->assertEquals(2, self::countServerRequestsOfLoad($testedStore));
                    $this->assertEquals(1, self::countServerRequestsOfLoad($testedStore));
                } finally {
                    $testedStore->close();
                }
            });
        } finally {
            $store->close();
        }
    }

    private function withServerWideClientConfigurationRestored(DocumentStoreInterface $store, callable $action): void
    {
        $original = $store->maintenance()->server()->send(new GetServerWideClientConfigurationOperation());
        try {
            $action();
        } finally {
            if ($original === null) {
                $original = new ClientConfiguration();
                $original->setDisabled(true);
            }
            $store->maintenance()->server()->send(new PutServerWideClientConfigurationOperation($original));
        }
    }

    private static function clientConfiguration(
        ReadBalanceBehavior $readBalanceBehavior,
        ?LoadBalanceBehavior $loadBalanceBehavior = null,
        ?int $loadBalancerContextSeed = null
    ): ClientConfiguration {
        $configuration = new ClientConfiguration();
        $configuration->setReadBalanceBehavior($readBalanceBehavior);
        $configuration->setLoadBalanceBehavior($loadBalanceBehavior);
        $configuration->setLoadBalancerContextSeed($loadBalancerContextSeed);
        $configuration->setDisabled(false);

        return $configuration;
    }

    private static function forceClientConfigurationUpdate(DocumentStoreInterface $store): void
    {
        $session = $store->openSession();
        try {
            $session->load(stdClass::class, 'users/1');
        } finally {
            $session->close();
        }
    }

    private static function countServerRequestsOfLoad(DocumentStoreInterface $store): int
    {
        $session = $store->openSession();
        try {
            $requestExecutor = $session->advanced()->getRequestExecutor();
            $before = $requestExecutor->numberOfServerRequests->get();
            $session->load(stdClass::class, 'users/1');

            return $requestExecutor->numberOfServerRequests->get() - $before;
        } finally {
            $session->close();
        }
    }
}
