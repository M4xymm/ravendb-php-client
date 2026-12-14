<?php

namespace tests\RavenDB\Test\Issues\RavenDB_12946Test;

use tests\RavenDB\RemoteTestBase;

class RavenDB_12946Test extends RemoteTestBase
{
    public function testRavenShouldSupportIncludeMoreThanOnceOnSameDoc(): void
    {
        $numberOfDocs = 335;

        $store = $this->getDocumentStore("t15_12946");
        try {
            $session = $store->openSession();
            try {
                $item = new User2();
                $item->id = "Users/1";

                $lookup = new Lookup();
                $lookup->id = "Lookup/User/ByUsername/Kamranicus";
                $lookup->referenceId = "Users/1";

                for ($i = 0; $i < $numberOfDocs; $i++) {
                    $reference = new BookReference();
                    $reference->bookId = "Books/" . $i;
                    $item->collection[] = $reference;

                    $book = new Book();
                    $book->id = "Books/" . $i;
                    $session->store($book);
                }

                $session->store($lookup);
                $session->store($item);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $lookupByUsername = $session->include("referenceId")->load(Lookup::class, "Lookup/User/ByUsername/Kamranicus");

                $user = $session->load(User2::class, $lookupByUsername->referenceId);

                $item = $session->include("collection[].bookId")->load(User2::class, $user->id);

                $books = [];
                foreach ($item->collection as $bookReference) {
                    $books[] = $session->load(Book::class, $bookReference["bookId"]);
                }

                $this->assertCount($numberOfDocs, $books);
                $this->assertEquals(2, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
