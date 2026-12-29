<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use DateTimeImmutable;
use LaCochera\Shared\Domain\Transaction;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

/** The only way to change a time entry: every write and its audit line succeed or fail together. */
final class AuditedEntryWriter
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditLog $audit,
        private readonly Transaction $transaction,
    ) {
    }

    public function create(TimeEntry $entry, AuditAction $action, int $authorId, string $reason, DateTimeImmutable $at): TimeEntry
    {
        return $this->transaction->run(function () use ($entry, $action, $authorId, $reason, $at): TimeEntry {
            $saved = $this->entries->add($entry);
            $this->audit->append(new AuditRecord($saved->id, $authorId, $at, $action, null, $saved->snapshot(), $reason));

            return $saved;
        });
    }

    public function update(TimeEntry $before, TimeEntry $after, AuditAction $action, int $authorId, string $reason, DateTimeImmutable $at): TimeEntry
    {
        return $this->transaction->run(function () use ($before, $after, $action, $authorId, $reason, $at): TimeEntry {
            $this->entries->save($after);
            $this->audit->append(new AuditRecord($after->id, $authorId, $at, $action, $before->snapshot(), $after->snapshot(), $reason));

            return $after;
        });
    }
}
