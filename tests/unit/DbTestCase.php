<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use yii\db\Connection;

abstract class DbTestCase extends TestCase
{
    protected Connection $db;

    protected function setUp(): void
    {
        // Runs on in-memory SQLite by default. Set URGESTA_TEST_DSN (and URGESTA_TEST_USER, URGESTA_TEST_PASS)
        // to run the same tests on MySQL, MariaDB or PostgreSQL; the tables are dropped and made again each time.
        $dsn = getenv('URGESTA_TEST_DSN') ?: 'sqlite::memory:';
        if (str_starts_with($dsn, 'sqlite') && !extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is needed for the in-memory test database.');
        }

        $this->db = new Connection([
            'dsn' => $dsn,
            'username' => getenv('URGESTA_TEST_USER') ?: null,
            'password' => getenv('URGESTA_TEST_PASS') ?: null,
            'tablePrefix' => '',
        ]);
        $this->db->open();
        foreach (['pagelock_rules', 'pagelock_attempts'] as $table) {
            $this->db->createCommand('DROP TABLE IF EXISTS ' . $table)->execute();
        }
        $driver = $this->db->getDriverName();
        $isMysql = $driver === 'mysql';
        $pk = ['mysql' => 'INT AUTO_INCREMENT PRIMARY KEY', 'pgsql' => 'SERIAL PRIMARY KEY'][$driver] ?? 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
        // [[name]] is quoted for each database: key is a reserved word in MySQL, and PostgreSQL keeps camelCase only when quoted.
        $this->db->createCommand("CREATE TABLE pagelock_rules (
            [[id]] $pk, [[scope]] VARCHAR(16) NOT NULL, [[target]] VARCHAR(255) NOT NULL,
            [[passwordHash]] VARCHAR(255) NOT NULL, [[dateCreated]] $dt NOT NULL, UNIQUE ([[scope]], [[target]]))")->execute();
        $this->db->createCommand("CREATE TABLE pagelock_attempts (
            [[key]] VARCHAR(64) NOT NULL PRIMARY KEY, [[hits]] INTEGER NOT NULL DEFAULT 0, [[expires]] INTEGER NOT NULL)")->execute();
    }
}
