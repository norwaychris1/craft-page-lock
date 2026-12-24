<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\UnlockToken;

class UnlockTokenTest extends TestCase
{
    private const SECRET = 'site-security-key';

    public function testValidTokenOpens(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertTrue(UnlockToken::verify($t, 3, self::SECRET, 'hash-a', 1000));
    }

    public function testExpiryIsEnforced(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertTrue(UnlockToken::verify($t, 3, self::SECRET, 'hash-a', 1999));
        $this->assertFalse(UnlockToken::verify($t, 3, self::SECRET, 'hash-a', 2000));
        $this->assertFalse(UnlockToken::verify($t, 3, self::SECRET, 'hash-a', 5000));
    }

    public function testExtendingTheExpiryBreaksTheSignature(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        [$id, , $mac] = explode('.', $t);
        $this->assertFalse(UnlockToken::verify("$id.9999999999.$mac", 3, self::SECRET, 'hash-a', 1000));
    }

    public function testTokenIsForOneRuleOnly(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertFalse(UnlockToken::verify($t, 4, self::SECRET, 'hash-a', 1000));
    }

    public function testChangingThePasswordInvalidatesTheToken(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertFalse(UnlockToken::verify($t, 3, self::SECRET, 'hash-b', 1000));
    }

    public function testAnotherSecretFails(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertFalse(UnlockToken::verify($t, 3, 'other-key', 'hash-a', 1000));
        $this->assertFalse(UnlockToken::verify($t, 3, '', 'hash-a', 1000));
    }

    public function testGarbageFails(): void
    {
        foreach ([null, '', 'x', '3.2000', '3.2000.', 'a.b.c', '3.2000.' . str_repeat('A', 43) . '.extra'] as $bad) {
            $this->assertFalse(UnlockToken::verify($bad, 3, self::SECRET, 'hash-a', 1000), (string)$bad);
        }
    }

    public function testTokenCarriesNothingAboutTheVisitor(): void
    {
        $t = UnlockToken::sign(3, 2000, self::SECRET, 'hash-a');
        $this->assertMatchesRegularExpression('/^3\.2000\.[A-Za-z0-9_-]+$/', $t);
    }
}
