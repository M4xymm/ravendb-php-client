<?php

namespace tests\RavenDB\Test\MailingList\_EtagIssueTest;

use RavenDB\Documents\Commands\Batches\PatchCommandData;
use RavenDB\Documents\Commands\Batches\SingleNodeBatchCommand;
use RavenDB\Documents\Commands\GetDocumentsCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\PatchRequest;
use tests\RavenDB\RemoteTestBase;

class EtagIssueTest extends RemoteTestBase
{
    private const PATCH_SCRIPT = "var _this = this;" .
        "function addRelation(clrType, relation, thisArg) {" .
        " relation['\$type'] = clrType; " .
        "   (thisArg || _this).relations.push(relation);" .
        "}" .
        "addRelation(args.relationClrType, args.relation);";

    public function testScriptedPatchShouldNotResultInConcurrencyExceptionForNewlyInsertedDocument(): void
    {
        $store = $this->getDocumentStore("t18_etag_issue");
        try {
            $organizations = [
                OrganizationProfile::create("organizations/1", "University of California"),
                OrganizationProfile::create("organizations/2", "University of Stanford"),
            ];
            $orgAdmins = [UserProfile::create("users/1"), UserProfile::create("users/2")];

            $this->storeWithOptimisticConcurrency($store, $organizations);
            $this->storeWithOptimisticConcurrency($store, $orgAdmins);
            $this->waitForIndexing($store);

            $patches = [];
            foreach ($orgAdmins as $i => $orgAdmin) {
                $patches[] = self::addRelation($orgAdmin->id, Relation::create("ManagerOf", $organizations[$i]));
                $patches[] = self::addRelation($organizations[$i]->id, Relation::create("HasManager", $orgAdmin));
            }

            $this->assertCount(0, $this->getRelations($store, "users/1"));
            $this->assertCount(0, $this->getRelations($store, "users/2"));

            $store->getRequestExecutor()->execute(new SingleNodeBatchCommand($store->getConventions(), $patches));

            $this->assertCount(1, $this->getRelations($store, "users/1"));
            $this->assertCount(1, $this->getRelations($store, "users/2"));
            $this->assertCount(1, $this->getRelations($store, "organizations/1"));
        } finally {
            $store->close();
        }
    }

    private static function addRelation(string $id, Relation $relation): PatchCommandData
    {
        $patch = PatchRequest::forScript(self::PATCH_SCRIPT);
        $patch->setValues([
            "relation" => $relation,
            "relationClrType" => $relation->type,
        ]);
        return new PatchCommandData($id, null, $patch);
    }

    private function getRelations(DocumentStoreInterface $store, string $id): array
    {
        $command = GetDocumentsCommand::forSingleDocument($id);
        $store->getRequestExecutor()->execute($command);
        return $command->getResult()->getResults()[0]["relations"];
    }

    private function storeWithOptimisticConcurrency(DocumentStoreInterface $store, array $profiles): void
    {
        $session = $store->openSession();
        try {
            $session->advanced()->setUseOptimisticConcurrency(true);
            foreach ($profiles as $profile) {
                $session->store($profile);
            }
            $session->saveChanges();
        } finally {
            $session->close();
        }
    }
}
