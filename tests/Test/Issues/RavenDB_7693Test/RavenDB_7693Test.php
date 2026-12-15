<?php

namespace tests\RavenDB\Test\Issues\RavenDB_7693Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_7693Test extends RemoteTestBase
{
    public function testSaveEntityWithEmptyListAfterLoad(): void
    {
        $store = $this->getDocumentStore("t16_7693");
        try {
            $session = $store->openSession();
            try {
                $projectTask = new ProjectTask();
                $projectTask->setProperty1("1");
                $session->store($projectTask);
                $session->saveChanges();
                $projectTaskId = $projectTask->getId();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->load(ProjectTask::class, $projectTaskId);

                $this->assertFalse($session->advanced()->hasChanges());
                $session->saveChanges();
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
