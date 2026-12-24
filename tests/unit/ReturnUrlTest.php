<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\ReturnUrl;

class ReturnUrlTest extends TestCase
{
    public function testLocalPathsPass(): void
    {
        $this->assertSame('/members/page?a=1', ReturnUrl::clean('/members/page?a=1'));
        $this->assertSame('/', ReturnUrl::clean('/'));
    }

    public function testOtherHostsAndOddInputFallBackToHome(): void
    {
        foreach (['', null, 'https://evil.example/', '//evil.example', '/\\evil.example', 'javascript:alert(1)', "/a\nb", 'members'] as $bad) {
            $this->assertSame('/', ReturnUrl::clean($bad), (string)$bad);
        }
    }
}
