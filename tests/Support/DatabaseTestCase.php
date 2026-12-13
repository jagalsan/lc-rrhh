<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Identity\Infrastructure\PdoUserRepository;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\DatabaseConnection;
use LaCochera\Shared\Infrastructure\Migration\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected const ROOT = __DIR__ . '/../..';

    protected Config $config;
    protected PDO $pdo;

    protected function setUp(): void
    {
        $base = Config::load(self::ROOT);
        $database = $base->get('TEST_DB_NAME');
        if ($database === '') {
            self::markTestSkipped('TEST_DB_NAME is not configured.');
        }
        $this->config = new Config([
            'DB_HOST' => $base->get('DB_HOST'),
            'DB_PORT' => $base->get('DB_PORT', '3306'),
            'DB_USER' => $base->get('DB_USER'),
            'DB_PASS' => $base->get('DB_PASS'),
            'DB_NAME' => $database,
            'ADMIN_INITIAL_PASSWORD' => 'integration-test-password',
        ]);
        $this->pdo = DatabaseConnection::create($this->config);
        $this->resetSchema();
        $this->migrate();
    }

    protected function userRepository(): PdoUserRepository
    {
        return new PdoUserRepository($this->pdo, new FixedClock(new DateTimeImmutable('2027-01-01 10:00:00')));
    }

    protected function migrate(): void
    {
        (new MigrationRunner($this->pdo, self::ROOT . '/database/migrations', self::ROOT . '/database/seed.sql'))->run();
    }

    protected function scalar(string $sql): mixed
    {
        $statement = $this->pdo->query($sql);

        return $statement === false ? null : $statement->fetchColumn();
    }

    protected function rowCount(string $table): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) FROM `' . $table . '`');

        return $statement === false ? 0 : (int) $statement->fetchColumn();
    }

    private function resetSchema(): void
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($this->pdo->query('SHOW TABLES') ?: [] as $row) {
            $table = (string) current($row);
            $this->pdo->exec('DROP TABLE `' . $table . '`');
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
