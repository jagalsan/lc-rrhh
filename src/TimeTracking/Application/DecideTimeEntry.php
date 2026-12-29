<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\EntryNotPendingException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class DecideTimeEntry
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    public function approve(User $admin, int $entryId, string $note): TimeEntry
    {
        return $this->decide($admin, $entryId, $note, true);
    }

    public function reject(User $admin, int $entryId, string $note): TimeEntry
    {
        if (trim($note) === '') {
            throw new ReasonRequiredException('Indica el motivo del rechazo.');
        }

        return $this->decide($admin, $entryId, $note, false);
    }

    private function decide(User $admin, int $entryId, string $note, bool $approved): TimeEntry
    {
        $admin->assertAdmin();
        $entry = $this->entries->get($entryId);
        if ($entry->status !== EntryStatus::PendingApproval) {
            throw new EntryNotPendingException();
        }
        $action = $approved ? AuditAction::Approve : AuditAction::Reject;
        $reason = trim($note) === '' ? 'Aprobado' : trim($note);

        return $this->writer->update($entry, $entry->decide($approved), $action, $admin->id, $reason, $this->clock->now());
    }
}
