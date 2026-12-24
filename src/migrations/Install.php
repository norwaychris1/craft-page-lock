<?php

namespace urgesta\pagelock\migrations;

use craft\db\Migration;
use urgesta\pagelock\services\RateLimiter;
use urgesta\pagelock\services\Rules;

class Install extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists(Rules::TABLE)) {
            $this->createTable(Rules::TABLE, [
                'id' => $this->primaryKey(),
                'scope' => $this->string(16)->notNull(),
                'target' => $this->string(255)->notNull(),
                'passwordHash' => $this->string(255)->notNull(),
                'dateCreated' => $this->dateTime()->notNull(),
            ]);
            $this->createIndex(null, Rules::TABLE, ['scope', 'target'], true);
        }

        if (!$this->db->tableExists(RateLimiter::TABLE)) {
            $this->createTable(RateLimiter::TABLE, [
                'key' => $this->string(64)->notNull(),
                'hits' => $this->integer()->notNull()->defaultValue(0),
                'expires' => $this->integer()->notNull(),
                'PRIMARY KEY([[key]])',
            ]);
            $this->createIndex(null, RateLimiter::TABLE, ['expires']);
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(RateLimiter::TABLE);
        $this->dropTableIfExists(Rules::TABLE);

        return true;
    }
}
