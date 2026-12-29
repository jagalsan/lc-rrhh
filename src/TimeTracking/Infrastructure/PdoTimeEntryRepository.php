<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Infrastructure;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\Exception\TimeEntryNotFoundException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;
use PDO;

final class PdoTimeEntryRepository implements TimeEntryRepository, TimeEntryQueries
{
    private const COLUMNS = 'id, user_id, work_date, started_at, ended_at, break_minutes, break_started_at, mode, source, status, note';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): TimeEntry
    {
        $entries = $this->select('id = ?', [$id]);

        return $entries[0] ?? throw new TimeEntryNotFoundException();
    }

    public function findOpenForUser(int $userId): TimeEntry
    {
        $entries = $this->select('user_id = ? AND status = ?', [$userId, EntryStatus::Open->value]);

        return $entries[0] ?? throw new NoOpenEntryException();
    }

    public function hasOpenEntry(int $userId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM time_entries WHERE user_id = ? AND status = ? LIMIT 1');
        $statement->execute([$userId, EntryStatus::Open->value]);

        return $statement->fetchColumn() !== false;
    }

    public function overlaps(int $userId, DateTimeImmutable $from, DateTimeImmutable $to, ?int $exceptEntryId = null): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM time_entries WHERE user_id = ? AND status <> ? AND id <> ? AND started_at < ?
               AND (ended_at IS NULL OR ended_at > ?) LIMIT 1'
        );
        $statement->execute([$userId, EntryStatus::Rejected->value, $exceptEntryId ?? 0, DatabaseTime::toDatabase($to), DatabaseTime::toDatabase($from)]);

        return $statement->fetchColumn() !== false;
    }

    public function add(TimeEntry $entry): TimeEntry
    {
        $this->pdo->prepare(
            'INSERT INTO time_entries (user_id, work_date, started_at, ended_at, break_minutes, break_started_at,
                mode, source, status, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $entry->userId, $entry->workDate->toString(), DatabaseTime::toDatabase($entry->startedAt),
            $this->nullableTime($entry->endedAt), $entry->breakMinutes, $this->nullableTime($entry->breakStartedAt),
            $entry->mode->value, $entry->source->value, $entry->status->value, $entry->note,
            DatabaseTime::toDatabase($entry->startedAt),
        ]);

        return $entry->withId((int) $this->pdo->lastInsertId());
    }

    public function save(TimeEntry $entry): void
    {
        $this->pdo->prepare(
            'UPDATE time_entries SET work_date = ?, started_at = ?, ended_at = ?, break_minutes = ?,
                break_started_at = ?, mode = ?, status = ? WHERE id = ?'
        )->execute([
            $entry->workDate->toString(), DatabaseTime::toDatabase($entry->startedAt), $this->nullableTime($entry->endedAt),
            $entry->breakMinutes, $this->nullableTime($entry->breakStartedAt), $entry->mode->value,
            $entry->status->value, $entry->id,
        ]);
    }

    public function betweenDates(array $userIds, LocalDate $from, LocalDate $to): array
    {
        if ($userIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($userIds), '?'));

        return $this->select("user_id IN ({$marks}) AND work_date BETWEEN ? AND ?", [...$userIds, $from->toString(), $to->toString()]);
    }

    public function pageForUser(int $userId, int $limit, int $offset): array
    {
        return $this->select('user_id = ?', [$userId], 'started_at DESC', sprintf('LIMIT %d OFFSET %d', $limit, $offset));
    }

    public function countForUser(int $userId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM time_entries WHERE user_id = ?');
        $statement->execute([$userId]);

        return (int) $statement->fetchColumn();
    }

    public function pendingApproval(): array
    {
        return $this->select('status = ?', [EntryStatus::PendingApproval->value]);
    }

    public function openStartedBefore(DateTimeImmutable $moment): array
    {
        return $this->select('status = ? AND started_at < ?', [EntryStatus::Open->value, DatabaseTime::toDatabase($moment)]);
    }

    /**
     * @param list<scalar> $parameters
     *
     * @return list<TimeEntry>
     */
    private function select(string $condition, array $parameters, string $orderBy = 'started_at', string $limit = ''): array
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . " FROM time_entries WHERE {$condition} ORDER BY {$orderBy} {$limit}");
        $statement->execute($parameters);

        return array_values(array_map(fn (array $row): TimeEntry => TimeEntry::restore([
            ...$row,
            'started_at' => DatabaseTime::fromDatabase((string) $row['started_at']),
            'ended_at' => $row['ended_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['ended_at']),
            'break_started_at' => $row['break_started_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['break_started_at']),
        ]), $statement->fetchAll()));
    }

    private function nullableTime(?DateTimeImmutable $moment): ?string
    {
        return $moment === null ? null : DatabaseTime::toDatabase($moment);
    }
}
