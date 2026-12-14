<?php

namespace tests\RavenDB\Test\Core\Commands\_DocumentsTest;

use RavenDB\Documents\Commands\DeleteDocumentCommand;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\Commands\HeadDocumentCommand;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Http\RequestExecutor;
use tests\RavenDB\Infrastructure\Entity\Company;
use tests\RavenDB\Infrastructure\Entity\Contact;
use tests\RavenDB\RemoteTestBase;

class DocumentsTest extends RemoteTestBase
{
    public function testCanPutGetUpdateAndDeleteDocument(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $executor = $store->getRequestExecutor();

            $putCommand = new PutDocumentCommand("companies/1", null, $this->companyJson());
            $executor->execute($putCommand);

            $this->assertNotNull($this->getDocument($executor, "companies/1"));

            $executor->execute(new PutDocumentCommand("users/2", null, [
                "name" => "testname2",
                "@metadata" => ["@collection" => "Users"],
            ]));

            $this->assertNotNull($this->getDocument($executor, "users/2"));

            $getAll = GetDocumentsCommand::withStartAndPageSize(0, 25);
            $executor->execute($getAll);
            $this->assertCount(2, $getAll->getResult()->getResults());

            $head = new HeadDocumentCommand("companies/1", null);
            $executor->execute($head);
            $this->assertNotNull($head->getResult());

            $getMetadata = GetDocumentsCommand::forSingleDocument("companies/1", null, true);
            $executor->execute($getMetadata);
            $document = $getMetadata->getResult()->getResults()[0];
            $this->assertCount(1, $document);
            $this->assertEquals("SomeMetadataValue", $document["@metadata"]["SomeMetadataKey"]);

            $executor->execute(new DeleteDocumentCommand("companies/1", $putCommand->getResult()->getChangeVector()));
            $this->assertNull($this->getDocument($executor, "companies/1"));

            $executor->execute(new DeleteDocumentCommand("users/2"));
            $this->assertNull($this->getDocument($executor, "users/2"));
        } finally {
            $store->close();
        }
    }

    public function testCanSkipBeyondCountForEmbeddedIterator(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $executor = $store->getRequestExecutor();
            $executor->execute(new PutDocumentCommand("companies/1", null, $this->companyJson()));
            $executor->execute(new PutDocumentCommand("users/2", null, [
                "name" => "testname2",
                "@metadata" => ["@collection" => "Users"],
            ]));

            $command = GetDocumentsCommand::withStartAndPageSize(10, 25);
            $executor->execute($command);
            $this->assertCount(0, $command->getResult()->getResults());
        } finally {
            $store->close();
        }
    }

    public function testCanGetDocumentsWhoseIdStartsWithAPrefix(): void
    {
        $store = $this->getDocumentStore("session_core");
        try {
            $session = $store->openSession();
            try {
                $company = new Company();
                $company->setName("Something with the desired prefix");
                $session->store($company);

                $contact = new Contact();
                $contact->setSurname("Something without the desired prefix");
                $session->store($contact);

                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $documents = $session->advanced()->loadStartingWith(Company::class, "Companies");
                $this->assertCount(1, $documents);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function getDocument(RequestExecutor $executor, string $id): ?array
    {
        $command = GetDocumentsCommand::forSingleDocument($id);
        $executor->execute($command);
        return $command->getResult()?->getResults()[0] ?? null;
    }

    private function companyJson(): array
    {
        return [
            "name" => "testname",
            "phone" => 1,
            "contacts" => [[], []],
            "address1" => "To be removed.",
            "address2" => "Address2",
            "@metadata" => [
                "@collection" => "Companies",
                "SomeMetadataKey" => "SomeMetadataValue",
            ],
        ];
    }
}
