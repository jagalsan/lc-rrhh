<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Migration;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDir,
        private readonly string $seedFile,
    ) {
    }

    /** @return list<string> names of the migrations applied in this run */
    public function run(): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                name VARCHAR(190) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $applied = [];
        foreach ($this->pendingMigrations() as $name => $path) {
            $this->pdo->exec($this->readFile($path));
            $this->pdo
                ->prepare('INSERT INTO schema_migrations (name, applied_at) VALUES (?, UTC_TIMESTAMP())')
                ->execute([$name]);
            $applied[] = $name;
        }
        $this->pdo->exec($this->readFile($this->seedFile));

        return $applied;
    }

    /** @return array<string, string> */
    private function pendingMigrations(): array
    {
        $done = $this->pdo->query('SELECT name FROM schema_migrations');
        $alreadyApplied = $done === false ? [] : $done->fetchAll(PDO::FETCH_COLUMN);
        $files = glob(rtrim($this->migrationsDir, '/') . '/*.sql') ?: [];
        sort($files);

        $pending = [];
        foreach ($files as $path) {
            $name = basename($path);
            if (!in_array($name, $alreadyApplied, true)) {
                $pending[$name] = $path;
            }
        }

        return $pending;
    }

    private function readFile(string $path): string
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException("Cannot read {$path}.");
        }

        return $sql;
    }
}
