<?php

namespace tests\RavenDB\Test\Issues\RavenDB_19447Test;

use RavenDB\Documents\Session\TimeSeries\TimeSeriesValue;

class TestObj
{
    #[TimeSeriesValue(0)]
    private float $a = 0.0;
    #[TimeSeriesValue(1)]
    private float $b = 0.0;
    #[TimeSeriesValue(2)]
    private float $c = 0.0;

    public function getA(): float
    {
        return $this->a;
    }

    public function setA(float $a): void
    {
        $this->a = $a;
    }

    public function getB(): float
    {
        return $this->b;
    }

    public function setB(float $b): void
    {
        $this->b = $b;
    }

    public function getC(): float
    {
        return $this->c;
    }

    public function setC(float $c): void
    {
        $this->c = $c;
    }
}
