<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\CacheHeaders;

class CacheHeadersTest extends TestCase
{
    public function testProtectedPagesAreNeverStoredByACache(): void
    {
        $h = CacheHeaders::forProtectedPage();
        $this->assertStringContainsString('no-store', $h['Cache-Control']);
        $this->assertStringContainsString('private', $h['Cache-Control']);
        $this->assertSame('Cookie', $h['Vary']);
        $this->assertStringContainsString('noindex', $h['X-Robots-Tag']);
    }
}
