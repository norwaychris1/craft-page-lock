<?php

namespace urgesta\pagelock\tests\unit;

use urgesta\pagelock\services\RateLimiter;

class RateLimiterTest extends DbTestCase
{
    private function limiter(int $now = 10000): RateLimiter
    {
        $l = new RateLimiter();
        $l->connection = $this->db;
        $l->secret = 'key';
        $l->maxTries = 3;
        $l->windowSeconds = 600;
        $l->now = $now;

        return $l;
    }

    public function testBlocksAfterTheAllowedWrongTries(): void
    {
        $l = $this->limiter();
        $k = $l->key('203.0.113.9', 1);
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($l->isBlocked($k), "try $i");
            $l->recordFailure($k);
        }
        $this->assertTrue($l->isBlocked($k));
    }

    public function testBlockEndsWhenTheWindowEnds(): void
    {
        $l = $this->limiter(10000);
        $k = $l->key('203.0.113.9', 1);
        for ($i = 0; $i < 3; $i++) {
            $l->recordFailure($k);
        }
        $l->now = 10000 + 599;
        $this->assertTrue($l->isBlocked($k));
        $l->now = 10000 + 600;
        $this->assertFalse($l->isBlocked($k));
    }

    public function testVisitorsAndRulesAreCountedSeparately(): void
    {
        $l = $this->limiter();
        $k = $l->key('203.0.113.9', 1);
        for ($i = 0; $i < 3; $i++) {
            $l->recordFailure($k);
        }
        $this->assertFalse($l->isBlocked($l->key('203.0.113.10', 1)));
        $this->assertFalse($l->isBlocked($l->key('203.0.113.9', 2)));
    }

    public function testSuccessClearsTheCount(): void
    {
        $l = $this->limiter();
        $k = $l->key('203.0.113.9', 1);
        $l->recordFailure($k);
        $l->recordFailure($k);
        $l->clear($k);
        $l->recordFailure($k);
        $this->assertFalse($l->isBlocked($k));
    }

    public function testNoIpAddressIsStoredAndExpiredRowsAreDeleted(): void
    {
        $l = $this->limiter(10000);
        $l->recordFailure($l->key('203.0.113.9', 1));
        $dump = json_encode($this->db->createCommand('SELECT * FROM pagelock_attempts')->queryAll());
        $this->assertStringNotContainsString('203.0.113.9', $dump);
        $this->assertSame(64, strlen($l->key('203.0.113.9', 1)));

        $l->now = 10000 + 601;
        $l->recordFailure($l->key('198.51.100.1', 1));
        $this->assertSame(1, (int)$this->db->createCommand('SELECT COUNT(*) FROM pagelock_attempts')->queryScalar());
    }

    public function testTheKeyChangesEveryWindowSoItCannotBeLinkedLater(): void
    {
        $l = $this->limiter(10000);
        $a = $l->key('203.0.113.9', 1);
        $l->now = 10000 + 600;
        $this->assertNotSame($a, $l->key('203.0.113.9', 1));
    }
}
