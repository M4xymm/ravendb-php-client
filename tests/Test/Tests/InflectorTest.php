<?php

namespace tests\RavenDB\Test\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RavenDB\Utils\StringUtils;

class InflectorTest extends TestCase
{
    #[TestWith(['User', 'Users'])]
    #[TestWith(['Users', 'Users'])]
    #[TestWith(['tanimport', 'tanimports'])]
    #[TestWith(['tanimports', 'tanimports'])]
    public function testCanUsePluralizeSafelyOnMaybeAlreadyPluralizedWords(string $word, string $expected): void
    {
        $this->assertEquals($expected, StringUtils::pluralize($word));
    }
}
