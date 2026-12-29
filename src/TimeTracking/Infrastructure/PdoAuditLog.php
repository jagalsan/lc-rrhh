<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Infrastructure;

use LaCochera\Shared\Infrastructure\DatabaseTime;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use PDO;

final class PdoAuditLog implements AuditLog
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function append(AuditRecord $record): void
    {
        $this->pdo->prepare(
            'INSERT INTO time_entry_audit (entry_id, changed_by, changed_at, action, old_json, new_json, reason)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $record->entryId,
            $record->changedBy,
            DatabaseTime::toDatabase($record->changedAt),
            $record->action->value,
            $record->old === null ? null : json_encode($record->old, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $record->new === null ? null : json_encode($record->new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $record->reason,
        ]);
    }

    public function forEntry(int $entryId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM time_entry_audit WHERE entry_id = ? ORDER BY id');
        $statement->execute([$entryId]);

        return array_values(array_map(fn (array $row): AuditRecord => new AuditRecord(
            (int) $row['entry_id'],
            (int) $row['changed_by'],
            DatabaseTime::fromDatabase((string) $row['changed_at']),
            AuditAction::from((string) $row['action']),
            $this->decode($row['old_json']),
            $this->decode($row['new_json']),
            (string) $row['reason'],
        ), $statement->fetchAll()));
    }

    /** @return array<string, scalar|null>|null */
    private function decode(mixed $json): ?array
    {
        if (!is_string($json)) {
            return null;
        }
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : null;
    }
}
