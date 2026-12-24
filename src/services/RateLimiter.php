<?php

namespace urgesta\pagelock\services;

use yii\base\Component;
use yii\db\Connection;
use yii\db\Query;

/**
 * Limits wrong password tries. It never stores an IP address. It stores an
 * HMAC of the address and the rule id, made with a key that changes every
 * window, so the row cannot be turned back into an address and is deleted a few
 * minutes later when the window ends.
 */
class RateLimiter extends Component
{
    public const TABLE = '{{%pagelock_attempts}}';

    public ?Connection $connection = null;

    public string $secret = '';

    /** Wrong tries allowed per window. */
    public int $maxTries = 5;

    /** Window length in seconds. */
    public int $windowSeconds = 600;

    /** Clock override for tests. */
    public ?int $now = null;

    public function getDb(): Connection
    {
        return $this->connection ?? \Craft::$app->getDb();
    }

    public function key(?string $ip, int $ruleId): string
    {
        $bucket = intdiv($this->time(), max(1, $this->windowSeconds));

        return hash_hmac('sha256', ($ip ?? '') . '|' . $ruleId, $this->secret . '|' . $bucket);
    }

    public function isBlocked(string $key): bool
    {
        $hits = (new Query())
            ->select('hits')
            ->from(self::TABLE)
            ->where(['and', ['key' => $key], ['>', 'expires', $this->time()]])
            ->scalar($this->getDb());

        return $hits !== false && (int)$hits >= $this->maxTries;
    }

    public function recordFailure(string $key): void
    {
        $db = $this->getDb();
        $now = $this->time();
        $db->createCommand()->delete(self::TABLE, ['<=', 'expires', $now])->execute();

        $updated = $db->createCommand()
            ->update(self::TABLE, ['hits' => new \yii\db\Expression('hits + 1')], ['key' => $key])
            ->execute();

        if ($updated === 0) {
            $db->createCommand()->insert(self::TABLE, [
                'key' => $key,
                'hits' => 1,
                'expires' => $now + $this->windowSeconds,
            ])->execute();
        }
    }

    public function clear(string $key): void
    {
        $this->getDb()->createCommand()->delete(self::TABLE, ['key' => $key])->execute();
    }

    private function time(): int
    {
        return $this->now ?? time();
    }
}
