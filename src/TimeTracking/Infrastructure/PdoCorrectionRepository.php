<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Infrastructure;

use DateTimeImmutable;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use LaCochera\TimeTracking\Domain\CorrectionRepository;
use LaCochera\TimeTracking\Domain\CorrectionRequest;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\CorrectionNotFoundException;
use PDO;

final class PdoCorrectionRepository implements CorrectionRepository
{
    private const COLUMNS = 'id, entry_id, requested_by, requested_at, proposed_started_at, proposed_ended_at, proposed_break_minutes, proposed_mode, reason, status';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): CorrectionRequest
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM time_entry_corrections WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : throw new CorrectionNotFoundException();
    }

    public function add(CorrectionRequest $request): CorrectionRequest
    {
        $this->pdo->prepare(
            'INSERT INTO time_entry_corrections (entry_id, requested_by, requested_at, proposed_started_at, proposed_ended_at,
                proposed_break_minutes, proposed_mode, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $request->entryId, $request->requestedBy, DatabaseTime::toDatabase($request->requestedAt),
            DatabaseTime::toDatabase($request->proposedStart),
            $request->proposedEnd === null ? null : DatabaseTime::toDatabase($request->proposedEnd),
            $request->proposedBreakMinutes, $request->proposedMode->value, $request->reason, $request->status,
        ]);

        return $request->withId((int) $this->pdo->lastInsertId());
    }

    public function hasPendingForEntry(int $entryId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM time_entry_corrections WHERE entry_id = ? AND status = ? LIMIT 1');
        $statement->execute([$entryId, CorrectionRequest::STATUS_PENDING]);

        return $statement->fetchColumn() !== false;
    }

    public function pending(): array
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM time_entry_corrections WHERE status = ? ORDER BY requested_at');
        $statement->execute([CorrectionRequest::STATUS_PENDING]);

        return array_values(array_map($this->hydrate(...), $statement->fetchAll()));
    }

    public function recordDecision(CorrectionRequest $request, int $decidedBy, DateTimeImmutable $at, string $note): void
    {
        $this->pdo->prepare('UPDATE time_entry_corrections SET status = ?, decided_by = ?, decided_at = ?, decision_note = ? WHERE id = ?')
            ->execute([$request->status, $decidedBy, DatabaseTime::toDatabase($at), $note, $request->id]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): CorrectionRequest
    {
        return new CorrectionRequest(
            (int) $row['id'],
            (int) $row['entry_id'],
            (int) $row['requested_by'],
            DatabaseTime::fromDatabase((string) $row['requested_at']),
            DatabaseTime::fromDatabase((string) $row['proposed_started_at']),
            $row['proposed_ended_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['proposed_ended_at']),
            (int) $row['proposed_break_minutes'],
            EntryMode::from((string) $row['proposed_mode']),
            (string) $row['reason'],
            (string) $row['status'],
        );
    }
}
