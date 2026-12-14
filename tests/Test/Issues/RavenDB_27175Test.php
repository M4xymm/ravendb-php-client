<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\DocumentStore;
use RavenDB\Documents\Subscriptions\SubscriptionBatch;
use RavenDB\Documents\Subscriptions\SubscriptionOpeningStrategy;
use RavenDB\Documents\Subscriptions\SubscriptionWorker;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerOptions;
use RavenDB\Documents\Subscriptions\SubscriptionWorkerStatus;
use RavenDB\Exceptions\Documents\Subscriptions\SubscriptionDoesNotExistException;
use RavenDB\Type\Duration;
use RuntimeException;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\RemoteTestBase;

// The C# tests break the connection from inside the server; here the first established connection is broken by a
// listener throwing, which the worker treats as an unexpected, recoverable failure. WaitForFree lets the reconnect wait
// until the server has released the dropped connection.
class RavenDB_27175Test extends RemoteTestBase
{
    public function testCanBeNotifiedOnReconnectionOfAnIdleSubscription(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $worker = $this->idleWorker($store, Duration::ofMillis(16));

            $connections = 0;
            $worker->addOnEstablishedSubscriptionConnection(function () use ($worker, &$connections) {
                if (++$connections === 1) {
                    throw new RuntimeException("Simulating a broken connection");
                }
                $worker->close();
            });

            $retries = 0;
            $worker->addOnSubscriptionConnectionRetry(function () use (&$retries) {
                $retries++;
            });

            $worker->run(fn() => null);

            $this->assertEquals(2, $connections);
            $this->assertEquals(1, $retries);
        } finally {
            $store->close();
        }
    }

    public function testStatusFollowsTheWorkerFromConnectingThroughProcessing(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("RavenDB");
                $session->store($company);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $name = $store->subscriptions()->create(Company::class);
            $worker = $store->subscriptions()->getSubscriptionWorker($name, Company::class);

            $this->assertTrue($worker->getStatus()->getState()->isNotStarted());
            $this->assertNull($worker->getStatus()->getException());

            $observed = [];
            $raisedBy = [];
            $worker->addOnStateChanged(function (SubscriptionWorker $sender, SubscriptionWorkerStatus $status) use (&$observed, &$raisedBy) {
                $raisedBy[] = $sender;
                $observed[] = $status->getState()->getValue();
            });

            $stateAfterAcknowledgment = null;
            $worker->addAfterAcknowledgmentListener(function () use ($worker, &$stateAfterAcknowledgment) {
                $stateAfterAcknowledgment = $worker->getStatus()->getState();
                $worker->close();
            });

            $stateWhileProcessing = null;
            $worker->run(function (SubscriptionBatch $batch) use ($worker, &$stateWhileProcessing) {
                $stateWhileProcessing = $worker->getStatus()->getState();
            });

            $this->assertTrue($stateWhileProcessing->isProcessing());
            $this->assertTrue($stateAfterAcknowledgment->isWaitingForDocuments());
            $this->assertEquals(["Connecting", "WaitingForDocuments", "Processing"], array_slice($observed, 0, 3));

            $this->assertNotEmpty($raisedBy);
            foreach ($raisedBy as $sender) {
                $this->assertSame($worker, $sender);
            }
        } finally {
            $store->close();
        }
    }

    public function testStatusReportsRetryingWithTheFailureThatCausedIt(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $worker = $this->idleWorker($store, Duration::ofSeconds(1));

            $statusWhenConnected = [];
            $connections = 0;
            $worker->addOnEstablishedSubscriptionConnection(function () use ($worker, &$connections, &$statusWhenConnected) {
                $statusWhenConnected[] = $worker->getStatus();
                if (++$connections === 1) {
                    throw new RuntimeException("Simulating a broken connection for '" . $worker->getSubscriptionName() . "'");
                }
                $worker->close();
            });

            $retrying = null;
            $worker->addOnStateChanged(function (SubscriptionWorker $sender, SubscriptionWorkerStatus $status) use (&$retrying) {
                if ($status->getState()->isRetrying()) {
                    $retrying ??= $status;
                }
            });

            $worker->run(fn() => null);

            $this->assertTrue($statusWhenConnected[0]->getState()->isWaitingForDocuments());
            $this->assertNull($statusWhenConnected[0]->getException());

            $this->assertNotNull($retrying);
            $this->assertNotNull($retrying->getException());
            $this->assertStringContainsString(
                "Simulating a broken connection for '" . $worker->getSubscriptionName() . "'",
                $retrying->getException()->getMessage()
            );

            $this->assertTrue($statusWhenConnected[1]->getState()->isWaitingForDocuments());
            $this->assertNull($statusWhenConnected[1]->getException());
        } finally {
            $store->close();
        }
    }

    public function testStatusIsFaultedWithTheFailureWhenTheWorkerGivesUp(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $worker = $store->subscriptions()->getSubscriptionWorker(new SubscriptionWorkerOptions("no-such-subscription"), Company::class);

            try {
                $worker->run(fn() => null);
                $this->fail("Expected the worker to give up on a missing subscription");
            } catch (SubscriptionDoesNotExistException $e) {
                $this->assertTrue($worker->getStatus()->getState()->isFaulted());
                $this->assertSame($e, $worker->getStatus()->getException());
            }
        } finally {
            $store->close();
        }
    }

    public function testStatusIsStoppedAfterDispose(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $worker = $this->idleWorker($store, Duration::ofMillis(100));
            $worker->addOnEstablishedSubscriptionConnection(fn() => $worker->close());

            $worker->run(fn() => null);

            $this->assertTrue($worker->getStatus()->getState()->isStopped());
            $this->assertNull($worker->getStatus()->getException());
        } finally {
            $store->close();
        }
    }

    public function testStatusIsStoppedAfterDisposingAWorkerThatWasNeverRun(): void
    {
        $store = $this->getDocumentStore("t5_27175");
        try {
            $name = $store->subscriptions()->create(Company::class);
            $worker = $store->subscriptions()->getSubscriptionWorker($name, Company::class);

            $this->assertTrue($worker->getStatus()->getState()->isNotStarted());

            $worker->close();

            $this->assertTrue($worker->getStatus()->getState()->isStopped());
        } finally {
            $store->close();
        }
    }

    private function idleWorker(DocumentStore $store, Duration $timeToWaitBeforeConnectionRetry): SubscriptionWorker
    {
        $name = $store->subscriptions()->create(Company::class);

        $options = new SubscriptionWorkerOptions($name);
        $options->setTimeToWaitBeforeConnectionRetry($timeToWaitBeforeConnectionRetry);
        $options->setStrategy(SubscriptionOpeningStrategy::waitForFree());
        return $store->subscriptions()->getSubscriptionWorker($options, Company::class);
    }
}
