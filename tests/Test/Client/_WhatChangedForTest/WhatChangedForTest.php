<?php

namespace tests\RavenDB\Test\Client\_WhatChangedForTest;

use Ramsey\Uuid\Uuid;
use RavenDB\Documents\DocumentStore;
use tests\RavenDB\RemoteTestBase;
use tests\RavenDB\Test\Client\_WhatChangedTest\Arr;
use tests\RavenDB\Test\Client\_WhatChangedTest\BasicAge;
use tests\RavenDB\Test\Client\_WhatChangedTest\BasicName;
use tests\RavenDB\Test\Client\_WhatChangedTest\Doc;
use tests\RavenDB\Test\Client\_WhatChangedTest\FloatNumber;
use tests\RavenDB\Test\Client\_WhatChangedTest\IntNumber;
use tests\RavenDB\Test\Client\_WhatChangedTest\NameAndAge;
use tests\RavenDB\Test\Client\_WhatChangedTest\TestObject;

class WhatChangedForTest extends RemoteTestBase
{
    private bool $preserveDocumentPropertiesNotFoundOnModel = true;

    protected function customizeStore(DocumentStore &$store): void
    {
        $store->getConventions()
            ->setPreserveDocumentPropertiesNotFoundOnModel($this->preserveDocumentPropertiesNotFoundOnModel);
    }

    public function testWhatChangedForNewField(): void
    {
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $basicName = new BasicName();
                $basicName->setName("Toli");
                $newSession->store($basicName, "users/1");

                $this->assertCount(1, $newSession->advanced()->whatChangedFor($basicName));
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $user = $newSession->load(NameAndAge::class, "users/1");
                $user->setAge(5);
                $changes = $newSession->advanced()->whatChangedFor($user);
                $this->assertCount(1, $changes);
                $this->assertTrue($changes[0]->getChange()->isNewField());
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForArrayValueChanged(): void
    {
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $arr = new Arr();
                $arr->setArray(["a", 1, "b"]);
                $newSession->store($arr, "users/1");
                $changes = $newSession->advanced()->whatChangedFor($arr);

                $this->assertCount(1, $changes);
                $this->assertTrue($changes[0]->getChange()->isDocumentAdded());
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $arr = $newSession->load(Arr::class, "users/1");
                $arr->setArray(["a", 2, "c"]);

                $changes = $newSession->advanced()->whatChangedFor($arr);
                $this->assertCount(2, $changes);

                $this->assertTrue($changes[0]->getChange()->isArrayValueChanged());
                $this->assertEquals(1, $changes[0]->getFieldOldValue());
                $this->assertEquals(2, $changes[0]->getFieldNewValue());

                $this->assertTrue($changes[1]->getChange()->isArrayValueChanged());
                $this->assertEquals("b", $changes[1]->getFieldOldValue());
                $this->assertEquals("c", $changes[1]->getFieldNewValue());
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForArrayValueAdded(): void
    {
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $arr = new Arr();
                $arr->setArray(["a", 1, "b"]);
                $newSession->store($arr, "arr/1");
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $arr = $newSession->load(Arr::class, "arr/1");
                $arr->setArray(["a", 1, "b", "c", 2]);

                $changes = $newSession->advanced()->whatChangedFor($arr);
                $this->assertCount(2, $changes);

                $this->assertTrue($changes[0]->getChange()->isArrayValueAdded());
                $this->assertNull($changes[0]->getFieldOldValue());
                $this->assertEquals("c", $changes[0]->getFieldNewValue());

                $this->assertTrue($changes[1]->getChange()->isArrayValueAdded());
                $this->assertNull($changes[1]->getFieldOldValue());
                $this->assertEquals(2, $changes[1]->getFieldNewValue());
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForArrayValueRemoved(): void
    {
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $arr = new Arr();
                $arr->setArray(["a", 1, "b"]);
                $newSession->store($arr, "arr/1");
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $arr = $newSession->load(Arr::class, "arr/1");
                $arr->setArray(["a"]);

                $changes = $newSession->advanced()->whatChangedFor($arr);
                $this->assertCount(2, $changes);

                $this->assertTrue($changes[0]->getChange()->isArrayValueRemoved());
                $this->assertEquals(1, $changes[0]->getFieldOldValue());
                $this->assertNull($changes[0]->getFieldNewValue());

                $this->assertTrue($changes[1]->getChange()->isArrayValueRemoved());
                $this->assertEquals("b", $changes[1]->getFieldOldValue());
                $this->assertNull($changes[1]->getFieldNewValue());
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForRavenDB8169(): void
    {
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $anInt = new IntNumber();
                $anInt->setNumber(1);
                $newSession->store($anInt, "num/1");

                $aFloat = new FloatNumber();
                $aFloat->setNumber(2.0);
                $newSession->store($aFloat, "num/2");

                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $num = $newSession->load(FloatNumber::class, "num/1");
                $this->assertCount(0, $newSession->advanced()->whatChangedFor($num));
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $num = $newSession->load(IntNumber::class, "num/2");
                $this->assertCount(0, $newSession->advanced()->whatChangedFor($num));
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForDeleteAfterChangeValue(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $id = "ABC";
                $o = new TestObject();
                $o->setId($id);
                $o->setA("A");
                $o->setB("A");
                $session->store($o);
                $session->saveChanges();
                $this->assertFalse($session->advanced()->hasChanges());

                $o = $session->load(TestObject::class, $id);
                $o->setA("B");
                $o->setB("C");
                $session->delete($o);

                $whatChangedFor = $session->advanced()->whatChangedFor($o);

                $this->assertCount(1, $whatChangedFor);
                $this->assertTrue($whatChangedFor[0]->getChange()->isDocumentDeleted());

                $session->saveChanges();

                $o = $session->load(TestObject::class, $id);
                $this->assertNull($o);
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForCanSeeChangesWhenAddingGuidsToArray(): void
    {
        $store = $this->getDocumentStore();
        try {
            $session = $store->openSession();
            try {
                $d = new Doc();
                $d->addSomeGuid(Uuid::uuid4()->toString());
                $session->store($d, "d/1");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(Doc::class, "d/1");
                $d->addSomeGuid(Uuid::uuid4()->toString());

                $changes = $session->advanced()->whatChangedFor($d);
                $this->assertCount(1, $changes);
                $this->assertTrue($changes[0]->getChange()->isArrayValueAdded());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForRemovedField(): void
    {
        $this->preserveDocumentPropertiesNotFoundOnModel = false;
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $nameAndAge = new NameAndAge();
                $nameAndAge->setName("Toli");
                $nameAndAge->setAge(5);
                $newSession->store($nameAndAge, "users/1");

                $this->assertCount(1, $newSession->advanced()->whatChangedFor($nameAndAge));
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $user = $newSession->load(BasicAge::class, "users/1");
                $changes = $newSession->advanced()->whatChangedFor($user);
                $this->assertCount(1, $changes);
                $this->assertTrue($changes[0]->getChange()->isRemovedField());
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForChangeField(): void
    {
        $this->preserveDocumentPropertiesNotFoundOnModel = false;
        $store = $this->getDocumentStore();
        try {
            $newSession = $store->openSession();
            try {
                $basicAge = new BasicAge();
                $basicAge->setAge(5);
                $newSession->store($basicAge, "users/1");

                $this->assertCount(1, $newSession->advanced()->whatChangedFor($basicAge));
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }

            $newSession = $store->openSession();
            try {
                $user = $newSession->load(IntNumber::class, "users/1");
                $changes = $newSession->advanced()->whatChangedFor($user);
                $this->assertCount(2, $changes);
                $this->assertTrue($changes[0]->getChange()->isRemovedField());
                $this->assertTrue($changes[1]->getChange()->isNewField());
                $newSession->saveChanges();
            } finally {
                $newSession->close();
            }
        } finally {
            $store->close();
        }
    }

    public function testWhatChangedForRemovingAndAddingSameAmountOfFieldsToObjectShouldWork(): void
    {
        $store = $this->getDocumentStore();
        try {
            $docId = "d/1";
            $session = $store->openSession();
            try {
                $d = new Doc();
                $session->store($d, $docId);
                $meta = $session->advanced()->getMetadataFor($d);
                $meta->put("Test-A", ["a", "a", "a"]);
                $meta->put("Test-C", ["c", "c", "c"]);
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(Doc::class, $docId);
                $meta = $session->advanced()->getMetadataFor($d);
                $meta->put("Test-A", ["b", "a", "c"]);

                $changes = $session->advanced()->whatChangedFor($d);
                $this->assertCount(2, $changes);
                $this->assertTrue($changes[0]->getChange()->isArrayValueChanged());
                $this->assertEquals("Test-A", $changes[0]->getFieldName());
                $this->assertTrue($changes[1]->getChange()->isArrayValueChanged());
                $this->assertEquals("Test-A", $changes[1]->getFieldName());
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(Doc::class, $docId);
                $meta = $session->advanced()->getMetadataFor($d);
                $meta->remove("Test-A");

                $changes = $session->advanced()->whatChangedFor($d);
                $this->assertCount(1, $changes);
                $this->assertTrue($changes[0]->getChange()->isRemovedField());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(Doc::class, $docId);
                $meta = $session->advanced()->getMetadataFor($d);
                $meta->remove("Test-A");
                $meta->remove("Test-C");
                $meta->put("Test-B", ["b", "b", "b"]);
                $meta->put("Test-D", ["d", "d", "d"]);

                $changes = $this->changeTypesByFieldName($session->advanced()->whatChangedFor($d));
                $this->assertCount(4, $changes);
                $this->assertTrue($changes["Test-A"]->isRemovedField());
                $this->assertTrue($changes["Test-C"]->isRemovedField());
                $this->assertTrue($changes["Test-B"]->isNewField());
                $this->assertTrue($changes["Test-D"]->isNewField());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $d = $session->load(Doc::class, $docId);
                $meta = $session->advanced()->getMetadataFor($d);
                $meta->remove("Test-A");
                $meta->put("Test-B", ["b", "b", "b"]);

                $changes = $this->changeTypesByFieldName($session->advanced()->whatChangedFor($d));
                $this->assertTrue($changes["Test-A"]->isRemovedField());
                $this->assertTrue($changes["Test-B"]->isNewField());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }

    private function changeTypesByFieldName(iterable $changes): array
    {
        $result = [];
        foreach ($changes as $change) {
            $this->assertArrayNotHasKey($change->getFieldName(), $result);
            $result[$change->getFieldName()] = $change->getChange();
        }
        return $result;
    }
}
