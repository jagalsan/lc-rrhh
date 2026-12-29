<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Shared\Domain\Transaction;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\Exception\TimeEntryNotFoundException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class InMemoryTimeTracking implements TimeEntryRepository, AuditLog, Transaction
{
    /** @var array<int, TimeEntry> */
    public array $entries = [];
    /** @var list<AuditRecord> */
    public array $records = [];

    public function get(int $id): TimeEntry
    {
        return $this->entries[$id] ?? throw new TimeEntryNotFoundException();
    }

    public function findOpenForUser(int $userId): TimeEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->userId === $userId && $entry->status === EntryStatus::Open) {
                return $entry;
            }
        }
        throw new NoOpenEntryException();
    }

    public function hasOpenEntry(int $userId): bool
    {
        try {
            $this->findOpenForUser($userId);

            return true;
        } catch (NoOpenEntryException) {
            return false;
        }
    }

    public function overlaps(int $userId, DateTimeImmutable $from, DateTimeImmutable $to, ?int $exceptEntryId = null): bool
    {
        foreach ($this->entries as $entry) {
            $end = $entry->endedAt ?? $to->modify('+1 day');
            if ($entry->userId === $userId && $entry->id !== $exceptEntryId && $entry->status !== EntryStatus::Rejected && $entry->startedAt < $to && $end > $from) {
                return true;
            }
        }

        return false;
    }

    public function add(TimeEntry $entry): TimeEntry
    {
        $saved = $entry->withId(count($this->entries) + 1);
        $this->entries[$saved->id] = $saved;

        return $saved;
    }

    public function save(TimeEntry $entry): void
    {
        $this->entries[$entry->id] = $entry;
    }

    public function append(AuditRecord $record): void
    {
        $this->records[] = $record;
    }

    public function forEntry(int $entryId): array
    {
        return array_values(array_filter($this->records, static fn (AuditRecord $r): bool => $r->entryId === $entryId));
    }

    public function run(callable $work): mixed
    {
        return $work();
    }
}
