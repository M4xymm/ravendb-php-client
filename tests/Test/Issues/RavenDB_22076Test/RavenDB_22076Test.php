<?php

namespace tests\RavenDB\Test\Issues\RavenDB_22076Test;

use Closure;
use RavenDB\Constants\Indexes;
use RavenDB\Documents\Indexes\IndexConfiguration;
use RavenDB\Documents\Indexes\IndexDefinition;
use RavenDB\Documents\Indexes\IndexDefinitionCompareDifferences;
use RavenDB\Documents\Indexes\IndexFieldOptions;
use RavenDB\Documents\Indexes\Vector\VectorEmbeddingType;
use RavenDB\Documents\Indexes\Vector\VectorOptions;
use RavenDB\Documents\Operations\Indexes\GetIndexesOperation;
use RavenDB\Documents\Operations\Indexes\PutIndexesOperation;
use RavenDB\Documents\Queries\Vector\VectorFieldFactoryInterface;
use RavenDB\Documents\Queries\Vector\VectorFieldValueFactoryInterface;
use RavenDB\Documents\Queries\Vector\VectorQuantizer;
use RavenDB\Documents\RavenVector;
use RavenDB\Documents\Session\DocumentQueryInterface;
use RavenDB\Exceptions\IllegalStateException;
use tests\RavenDB\Documents\Operations\Indexes\IndexOperationsTest\UsersVectorIndex;
use tests\RavenDB\Infrastructure\TestRunGuard;
use tests\RavenDB\RemoteTestBase;

class RavenDB_22076Test extends RemoteTestBase
{
    public function testRqlGeneration(): void
    {
        $cases = [
            "from 'Users' where vector.search(embedding.i8(EmbeddingField), \$p0, 0.65, 12)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn(VectorFieldFactoryInterface $f) => $f->withEmbedding("EmbeddingField", VectorEmbeddingType::int8()), fn(VectorFieldValueFactoryInterface $v) => $v->byEmbedding([2.5, 3.3]), 0.65, 12),
            "from 'Users' where vector.search(VectorField, \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withField("VectorField"), fn($v) => $v->byText("aaaa")),
            "from 'Users' where vector.search(embedding.text_i8(TextField), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("TextField")->targetQuantization(VectorEmbeddingType::int8()), fn($v) => $v->byText("aaaa")),
            "from 'Users' where vector.search(embedding.i8(EmbeddingField), \$p0, 0.65, null)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withEmbedding("EmbeddingField", VectorEmbeddingType::int8()), fn($v) => $v->byEmbedding([2.5, 3.3]), 0.65),
            "from 'Users' where vector.search(embedding.f32_i8(EmbeddingField), \$p0, 0.75, null)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withEmbedding("EmbeddingField")->targetQuantization(VectorEmbeddingType::int8()), fn($v) => $v->byBase64("abcd=="), 0.75),
            "from 'Users' where vector.search(embedding.f32_i1(EmbeddingField), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withEmbedding("EmbeddingField")->targetQuantization(VectorEmbeddingType::binary()), fn($v) => $v->byEmbeddings([[0.1, 0.2], [0.3, 0.4]])),
            "from 'Users' where vector.search(embedding.text(TextField), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("TextField"), fn($v) => $v->byTexts(["abc", "def"])),
            "from 'Users' where vector.search(embedding.i1(Base64Field), \$p0, 0.85, null)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withBase64("Base64Field", VectorEmbeddingType::binary()), fn($v) => $v->byBase64("ddddd=="), 0.85),
            "from 'Users' where exact(vector.search(EmbeddingBase64, \$p0, null, 25))" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withBase64("EmbeddingBase64"), fn($v) => $v->byBase64("abcd=="), null, 25, true),
            "from 'Users' where vector.search(embedding.text(TextField,ai.task('ai-task-identifier')), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("TextField")->usingTask("ai-task-identifier"), fn($v) => $v->byText("SomeText")),
            "from 'Users' where vector.search(embedding.text_i1(TextField,ai.task('ai-task-identifier')), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("TextField")->usingTask("ai-task-identifier")->targetQuantization(VectorEmbeddingType::binary()), fn($v) => $v->byText("SomeText")),
            "from 'Users' where vector.search(Vector, embedding.text(\$p0, ai.task('localaitask')))" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withField("Vector"), fn($v) => $v->byText("text", "localaitask")),
            "from 'Users' where vector.search(VectorField, embedding.forDoc(\$p0), null, 50)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withField("VectorField"), fn($v) => $v->forDocument("users/1"), null, 50),
            "from 'Users' where name = \$p0 and not vector.search(VectorField, \$p1)" =>
                fn(DocumentQueryInterface $q) => $q->whereEquals("name", "John")->andAlso()->not()->vectorSearch(fn($f) => $f->withField("VectorField"), fn($v) => $v->byEmbedding(new RavenVector([0.1, 0.2]))),
        ];

        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                foreach ($cases as $expected => $build) {
                    $this->assertEquals($expected, $build($session->advanced()->documentQuery(User::class))->toString());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testInvalidQuantizationThrows(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $this->assertThrowsMessage("Cannot quantize already quantized embeddings", fn() => $session->advanced()->documentQuery(User::class)
                    ->vectorSearch(fn($f) => $f->withEmbedding("EmbeddingField", VectorEmbeddingType::int8())->targetQuantization(VectorEmbeddingType::binary()), fn($v) => $v->byEmbedding([2.5, 3.3])));

                $this->assertThrowsMessage("Cannot quantize the embedding to Text", fn() => $session->advanced()->documentQuery(User::class)
                    ->vectorSearch(fn($f) => $f->withText("TextField")->targetQuantization(VectorEmbeddingType::text()), fn($v) => $v->byText("a")));

                $this->assertThrowsMessage("Embeddings generation task identifier set in value factory cannot be used with field factory", fn() => $session->advanced()->documentQuery(User::class)
                    ->vectorSearch(fn($f) => $f->withText("TextField")->usingTask("a"), fn($v) => $v->byText("a", "b")));

                $this->assertThrowsMessage("Cannot use vectorSearch without text(s), document id or embedding(s)", fn() => $session->advanced()->documentQuery(User::class)
                    ->vectorSearch(fn($f) => $f->withField("VectorField"), fn($v) => null));
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testQuantizer(): void
    {
        $rawEmbedding = [0.2, 0.3, -2.0, 1.0, 0.5, -1.0, -1.75, 0.0, 0.2, 0.3, -2.0, 1.0, 0.5, -1.0, -1.75, 0.0, 1.2];

        $this->assertEquals([13, 19, -127, 64, 32, -64, -111, 0, 13, 19, -127, 64, 32, -64, -111, 0, 76, 0, 0, 0, 64], VectorQuantizer::toInt8($rawEmbedding));
        $this->assertEquals([217, 217, 128], VectorQuantizer::toInt1($rawEmbedding));
    }

    public function testVectorSearchOnStaticIndexWithRavenVector(): void
    {
        if (!TestRunGuard::isServerVersionAtLeast(7, 0)) {
            $this->markTestSkipped("Vector search requires RavenDB 7.0 or later.");
        }

        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $match = new User();
                $match->setName("match");
                $match->setEmbedding(new RavenVector([0.1, 0.2]));
                $session->store($match, "users/1");

                $noMatch = new User();
                $noMatch->setName("nomatch");
                $noMatch->setEmbedding(new RavenVector([-0.9, -0.9]));
                $session->store($noMatch, "users/2");

                $session->saveChanges();
            } finally {
                $session->close();
            }

            (new UsersVectorIndex())->execute($store);
            $this->waitForIndexing($store);

            $session = $store->openSession();
            try {
                $loaded = $session->load(User::class, "users/1");
                $this->assertEqualsWithDelta([0.1, 0.2], $loaded->getEmbedding()->getEmbedding(), 0.0001);

                $results = $session->advanced()->documentQuery(User::class, UsersVectorIndex::class)
                    ->vectorSearch(fn($f) => $f->withField("embedding"), fn($v) => $v->byEmbedding([0.1, 0.2]), 0.5)
                    ->toList();

                $this->assertCount(1, $results);
                $this->assertEquals("match", $results[0]->getName());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testRqlGenerationForTaskQuantizationAndDocumentEmbeddings(): void
    {
        $cases = [
            "from 'Users' where vector.search(embedding.text_i8(TextField,ai.task('ai-task-identifier')), \$p0)" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("TextField")->usingTask("ai-task-identifier")->targetQuantization(VectorEmbeddingType::int8()), fn($v) => $v->byText("aaaa")),
            "from 'Users' where vector.search(Vector, embedding.forDoc(\$p0))" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withField("Vector"), fn($v) => $v->forDocument("items/1-A")),
            "from 'Users' where vector.search(embedding.text(Name), embedding.forDoc(\$p0))" =>
                fn(DocumentQueryInterface $q) => $q->vectorSearch(fn($f) => $f->withText("Name"), fn($v) => $v->forDocument("items/1-A")),
        ];

        $store = $this->getDocumentStore("t13_vector_rql");
        try {
            $session = $store->openSession();
            try {
                foreach ($cases as $expected => $build) {
                    $this->assertEquals($expected, $build($session->advanced()->documentQuery(User::class))->toString());
                }
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testVectorIndexDefinitionRoundTripsWithoutDifferences(): void
    {
        if (!TestRunGuard::isServerVersionAtLeast(7, 0)) {
            $this->markTestSkipped("Vector search requires RavenDB 7.0 or later.");
        }

        $store = $this->getDocumentStore("t13_vector_index");
        try {
            $vector = new VectorOptions();
            $vector->setDestinationEmbeddingType(VectorEmbeddingType::binary());
            $vector->setSourceEmbeddingType(VectorEmbeddingType::binary());
            $vector->setDimensions(1);

            $fieldOptions = new IndexFieldOptions();
            $fieldOptions->setVector($vector);

            $localDefinition = new IndexDefinition();
            $localDefinition->setName("Vector");
            $localDefinition->setMaps(["from doc in docs.Vector\nselect new \n{\n    vec = CreateVector(doc.Vector)\n}\n"]);
            $localDefinition->setFields(["Vec" => $fieldOptions]);
            $configuration = new IndexConfiguration();
            $configuration[Indexes::INDEXING_STATIC_SEARCH_ENGINE_TYPE] = "Corax";
            $localDefinition->setConfiguration($configuration);

            $store->maintenance()->send(new PutIndexesOperation($localDefinition));

            $definitionFromServer = $store->maintenance()->send(new GetIndexesOperation(0, 1))[0];

            $this->assertEquals(IndexDefinitionCompareDifferences::NONE, $localDefinition->compare($definitionFromServer));
        } finally {
            $store->close();
        }
    }

    private function assertThrowsMessage(string $message, Closure $action): void
    {
        try {
            $action();
            $this->fail("Expected IllegalStateException containing: " . $message);
        } catch (IllegalStateException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }

    public function testDefaultVectorEmbeddingType(): void
    {
        $options = new VectorOptions();

        $this->assertTrue($options->getSourceEmbeddingType()->isSingle());
        $this->assertTrue($options->getDestinationEmbeddingType()->isSingle());
    }
}
