<?php

namespace tests\RavenDB\Test\Issues;

use RavenDB\Documents\Commands\GetDocumentsCommand;
use tests\RavenDB\Infrastructure\Entity\Employee;
use tests\RavenDB\Infrastructure\Entity\Order;
use tests\RavenDB\RemoteTestBase;

class RavenDB_8063Test extends RemoteTestBase
{
    public function testIncludeShouldNotReturnDuplicates(): void
    {
        $store = $this->getDocumentStore("t16_8063");
        try {
            $session = $store->openSession();
            try {
                $employee = new Employee();
                $employee->setFirstName("John");
                $session->store($employee);

                $order = new Order();
                $order->setEmployee($employee->getId());
                $session->store($order);
                $orderId = $order->getId();
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $command = GetDocumentsCommand::forMultipleDocuments([$orderId], ["employee"]);
            $store->getRequestExecutor()->execute($command);

            $this->assertCount(1, $command->getResult()->getIncludes());
        } finally {
            $store->close();
        }
    }
}
