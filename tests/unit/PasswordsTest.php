<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\Passwords;

class PasswordsTest extends TestCase
{
    public function testHashIsNotThePasswordAndVerifies(): void
    {
        $hash = Passwords::hash('open sesame');
        $this->assertStringNotContainsString('open sesame', $hash);
        $this->assertNotNull(password_get_info($hash)['algo']);
        $this->assertTrue(Passwords::verify('open sesame', $hash));
        $this->assertFalse(Passwords::verify('open sesamE', $hash));
    }

    public function testSamePasswordGivesDifferentHashes(): void
    {
        $this->assertNotSame(Passwords::hash('same-pass'), Passwords::hash('same-pass'));
    }

    public function testShortPasswordIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Passwords::hash('abc');
    }

    public function testMissingRuleNeverVerifies(): void
    {
        $this->assertFalse(Passwords::verify('anything', null));
        $this->assertFalse(Passwords::verify('', ''));
    }
}
