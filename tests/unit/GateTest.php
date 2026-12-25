<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\Gate;
use urgesta\pagelock\services\Passwords;

class GateTest extends TestCase
{
    private function gate(int $now = 1000): Gate
    {
        $g = new Gate();
        $g->secret = 'key';
        $g->cookieHours = 2;
        $g->now = $now;
        $g->loadRules = fn() => [
            ['id' => 1, 'scope' => 'section', 'target' => 'news', 'passwordHash' => 'hash1'],
            ['id' => 2, 'scope' => 'pattern', 'target' => 'private/*', 'passwordHash' => 'hash2'],
            ['id' => 3, 'scope' => 'named', 'target' => 'team', 'passwordHash' => 'hash3'],
        ];

        return $g;
    }

    public function testUnguardedPageIsOpen(): void
    {
        $d = $this->gate()->evaluate(5, 'blog', 'about', []);
        $this->assertNull($d['rule']);
        $this->assertTrue($d['unlocked']);
    }

    public function testGuardedPageIsLockedWithoutCookie(): void
    {
        $d = $this->gate()->evaluate(5, 'news', 'news/a', []);
        $this->assertSame(1, $d['rule']['id']);
        $this->assertFalse($d['unlocked']);
    }

    public function testCookieFromTheUnlockOpensThePage(): void
    {
        $g = $this->gate();
        $rule = ['id' => 1, 'passwordHash' => 'hash1'];
        $cookies = [Gate::cookieName(1) => $g->issueToken($rule)];
        $this->assertTrue($g->evaluate(5, 'news', 'news/a', $cookies)['unlocked']);
    }

    public function testCookieLastsExactlyTheSetHours(): void
    {
        $g = $this->gate(1000);
        $cookies = [Gate::cookieName(1) => $g->issueToken(['id' => 1, 'passwordHash' => 'hash1'])];
        $this->assertSame(1000 + 7200, $g->expiry());

        $g->now = 1000 + 7199;
        $this->assertTrue($g->evaluate(5, 'news', 'x', $cookies)['unlocked']);
        $g->now = 1000 + 7200;
        $this->assertFalse($g->evaluate(5, 'news', 'x', $cookies)['unlocked']);
    }

    public function testCookieForAnotherRuleDoesNotOpenThisOne(): void
    {
        $g = $this->gate();
        $cookies = [Gate::cookieName(2) => $g->issueToken(['id' => 2, 'passwordHash' => 'hash2'])];
        $this->assertFalse($g->evaluate(5, 'news', 'x', $cookies)['unlocked']);
        // Copying that token under rule 1's cookie name fails too.
        $cookies = [Gate::cookieName(1) => $g->issueToken(['id' => 2, 'passwordHash' => 'hash2'])];
        $this->assertFalse($g->evaluate(5, 'news', 'x', $cookies)['unlocked']);
    }

    public function testChangedPasswordLocksAgain(): void
    {
        $g = $this->gate();
        $cookies = [Gate::cookieName(1) => $g->issueToken(['id' => 1, 'passwordHash' => 'old-hash'])];
        $this->assertFalse($g->evaluate(5, 'news', 'x', $cookies)['unlocked']);
    }

    public function testNamedRuleIsUsedByTheTag(): void
    {
        $g = $this->gate();
        $d = $g->evaluate(null, null, 'anything', [], 'team');
        $this->assertSame(3, $d['rule']['id']);
        $this->assertFalse($d['unlocked']);
        $this->assertNull($g->evaluate(null, null, 'anything', [], 'missing')['rule']);
    }

    public function testRealHashRoundTrip(): void
    {
        $hash = Passwords::hash('letmein');
        $g = $this->gate();
        $rule = ['id' => 9, 'passwordHash' => $hash];
        $this->assertTrue(Passwords::verify('letmein', $hash));
        $cookie = $g->issueToken($rule);
        $this->assertStringNotContainsString('letmein', $cookie);
        $this->assertStringNotContainsString($hash, $cookie);
    }

    public function testConsoleRequestHasNoCookiesAndUnlocksNothing(): void
    {
        // GraphQL run from a console command or a queue job: Craft's console request has no getCookies().
        if (!class_exists(\Craft::class, false)) {
            $craft = dirname((new \ReflectionClass(\yii\BaseYii::class))->getFileName(), 3) . '/craftcms/cms/src/Craft.php';
            if (!is_file($craft)) {
                $this->markTestSkipped('craftcms/cms is needed for this test.');
            }
            require_once $craft;
        }
        $before = \Craft::$app;
        \Craft::$app = new class {
            public function getRequest(): \craft\console\Request
            {
                return new \craft\console\Request();
            }
        };
        try {
            $rule = ['id' => 3, 'scope' => 'named', 'target' => 'team', 'passwordHash' => 'hash3'];
            $this->assertFalse($this->gate()->hasValidCookie($rule));
        } finally {
            \Craft::$app = $before;
        }
    }
}
