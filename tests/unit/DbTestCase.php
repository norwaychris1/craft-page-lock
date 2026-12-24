<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use yii\db\Connection;

abstract class DbTestCase extends TestCase
{
    protected Connection $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is needed for the in-memory test database.');
        }

        $this->db = new Connection(['dsn' => 'sqlite::memory:', 'tablePrefix' => '']);
        $this->db->open();
        $this->db->createCommand('CREATE TABLE pagelock_rules (
            id INTEGER PRIMARY KEY AUTOINCREMENT, scope TEXT NOT NULL, target TEXT NOT NULL,
            passwordHash TEXT NOT NULL, dateCreated TEXT NOT NULL, UNIQUE (scope, target))')->execute();
        $this->db->createCommand('CREATE TABLE pagelock_attempts (
            "key" TEXT PRIMARY KEY, hits INTEGER NOT NULL DEFAULT 0, expires INTEGER NOT NULL)')->execute();
    }
}
