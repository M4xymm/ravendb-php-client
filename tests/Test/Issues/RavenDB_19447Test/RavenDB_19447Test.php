<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19447Test;

use PHPUnit\Framework\Attributes\DataProvider;
use RavenDB\Utils\DateUtils;
use tests\RavenDB\Infrastructure\Entity\User;
use tests\RavenDB\RavenTestHelper;
use tests\RavenDB\RemoteTestBase;

class RavenDB_19447Test extends RemoteTestBase
{
    public static function tesCase1Provider(): array
    {
        return [
            [false, false],
            [false, true],
            [true, false],
            [true, true],
        ];
    }

    #[DataProvider('tesCase1Provider')]
    public function testTesCase1(bool $justCreate, bool $register): void
    {
        $store = $this->getDocumentStore("ts_c_19447");
        try {
            $baseline = RavenTestHelper::utcToday();

            $session = $store->openSession();
            try {
                $user = new User();
                $user->setName("Oren");
                $session->store($user, "users/ayende");
                $session->saveChanges();
            } finally {
                $session->close();
            }

            $mul = $justCreate ? 1 : 2;

            if ($register) {
                $store->timeSeries()->register(User::class, TestObj::class, "INC:Heartrate");
            }

            for ($i = 0; $i < $mul; $i++) {
                $session = $store->openSession();
                try {
                    $obj = new TestObj();
                    $obj->setA(1.1);
                    $obj->setB(2.2);
                    $obj->setC(3.3);

                    $session->incrementalTypedTimeSeriesFor(TestObj::class, "users/ayende", "INC:Heartrate")
                        ->increment(DateUtils::addMinutes($baseline, 2), $obj);
                    $session->saveChanges();
                } finally {
                    $session->close();
                }
            }

            $session = $store->openSession();
            try {
                $val = $session->incrementalTimeSeriesFor("users/ayende", "INC:Heartrate")->get();
                $this->assertCount(1, $val);
                $this->assertEquals([1.1 * $mul, 2.2 * $mul, 3.3 * $mul], $val[0]->getValues());
            } finally {
                $session->close();
            }

            $session = $store->openSession();
            try {
                $val = $session->incrementalTypedTimeSeriesFor(TestObj::class, "users/ayende", "INC:Heartrate")->get();
                $this->assertCount(1, $val);

                $entity = $val[0]->getValue();
                $this->assertNotNull($entity);
                $this->assertEquals(1.1 * $mul, $entity->getA());
                $this->assertEquals(2.2 * $mul, $entity->getB());
                $this->assertEquals(3.3 * $mul, $entity->getC());
            } finally {
                $session->close();
            }
        } finally {
            $store->close();
        }
    }
}
