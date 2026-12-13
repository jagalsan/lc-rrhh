<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Backup;

use PDO;

/** Pure-PHP SQL dump, because shared hosting often has no mysqldump. */
final class DatabaseDumper
{
    private const ROWS_PER_INSERT = 200;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param resource $out writable stream */
    public function dump($out): void
    {
        fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET time_zone = '+00:00';\n\n");
        foreach ($this->tables() as $table) {
            $this->dumpTable($out, $table);
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
    }

    /** @return list<string> */
    private function tables(): array
    {
        $statement = $this->pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'');

        return $statement === false ? [] : array_values(array_map(static fn (array $row): string => (string) current($row), $statement->fetchAll()));
    }

    /** @param resource $out */
    private function dumpTable($out, string $table): void
    {
        $quoted = '`' . str_replace('`', '``', $table) . '`';
        $create = $this->pdo->query("SHOW CREATE TABLE {$quoted}");
        $definition = $create === false ? [] : $create->fetch(PDO::FETCH_NUM);
        fwrite($out, "DROP TABLE IF EXISTS {$quoted};\n" . ($definition[1] ?? '') . ";\n\n");

        $rows = $this->pdo->query("SELECT * FROM {$quoted}");
        $batch = [];
        while ($rows !== false && ($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
            $batch[] = '(' . implode(',', array_map($this->literal(...), $row)) . ')';
            if (count($batch) === self::ROWS_PER_INSERT) {
                $this->flush($out, $quoted, $batch);
                $batch = [];
            }
        }
        $this->flush($out, $quoted, $batch);
        fwrite($out, "\n");
    }

    /**
     * @param resource     $out
     * @param list<string> $batch
     */
    private function flush($out, string $quotedTable, array $batch): void
    {
        if ($batch !== []) {
            fwrite($out, "INSERT INTO {$quotedTable} VALUES\n" . implode(",\n", $batch) . ";\n");
        }
    }

    private function literal(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        return $this->pdo->quote((string) $value);
    }
}
