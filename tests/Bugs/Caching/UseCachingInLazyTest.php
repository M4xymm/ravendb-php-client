<?php

namespace tests\RavenDB\Bugs\Caching;

use RavenDB\Constants\HttpStatusCode;
use RavenDB\Documents\Commands\MultiGet\GetRequest;
use RavenDB\Documents\Commands\MultiGet\GetRequestList;
use RavenDB\Documents\Session\Operations\MultiGetOperation;
use RavenDB\Utils\UrlUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RemoteTestBase;

class UseCachingInLazyTest extends RemoteTestBase
{
    private const NOT_EXIST_DOC_ID = "NotExistDocId";

    public function testLazilyLoad_WhenOneOfLoadedIsCachedAndNotModified_ShouldNotBeNull(): void
    {
        $cachedId = "users/cached";
        $notCachedId = "users/notCached";

        $store = $this->getDocumentStore('UseCachingInLazyTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                $session->store(new User(), $cachedId);
                $session->store(new User(), $notCachedId);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $session->advanced()->lazily()->load(User::class, $cachedId)->getValue();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $lazy = $session->advanced()->lazily()->load(User::class, $cachedId);
                $session->advanced()->lazily()->load(User::class, $notCachedId)->getValue();
                $this->assertNotNull($lazy->getValue());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLazilyLoad_WhenUseNotFoundCacheItem_ShouldReturnNull(): void
    {
        $store = $this->getDocumentStore('UseCachingInLazyTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                $lazy = $session->advanced()->lazily()->load(User::class, self::NOT_EXIST_DOC_ID);
                $this->assertNull($lazy->getValue());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $lazy = $session->advanced()->lazily()->load(User::class, self::NOT_EXIST_DOC_ID);
                $this->assertNull($lazy->getValue());
                $this->assertEquals(1, $session->advanced()->getNumberOfRequests());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testLazilyLoad_WhenQueryForNotFoundNotModified_ShouldUseCache(): void
    {
        $store = $this->getDocumentStore('UseCachingInLazyTest_' . bin2hex(random_bytes(4)));
        try {
            $session = $store->openSession();
            try {
                $session->advanced()->lazily()->load(User::class, self::NOT_EXIST_DOC_ID)->getValue();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $request = new GetRequest();
                $request->setUrl("/docs");
                $request->setQuery("?&id=" . UrlUtils::escapeDataString(self::NOT_EXIST_DOC_ID));

                $requests = new GetRequestList();
                $requests->append($request);

                $multiGetCommand = (new MultiGetOperation($session))->createRequest($requests);
                try {
                    $store->getRequestExecutor()->execute($multiGetCommand);
                    $statusCode = $multiGetCommand->getResult()[0]->getStatusCode();
                    $this->assertEquals(HttpStatusCode::NOT_MODIFIED, $statusCode);
                } finally {
                    $multiGetCommand->close();
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
