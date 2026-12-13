<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class CorrectTimeEntry
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    /** @param string $endTime empty to leave the entry open */
    public function execute(
        User $admin,
        int $entryId,
        LocalDate $date,
        string $startTime,
        string $endTime,
        int $breakMinutes,
        EntryMode $mode,
        string $reason,
    ): TimeEntry {
        $admin->assertAdmin();
        $reason = trim($reason);
        if ($reason === '') {
            throw new ReasonRequiredException();
        }
        $entry = $this->entries->get($entryId);
        $now = $this->clock->now();
        $zone = $now->getTimezone();
        $start = $date->atTime($startTime, $zone);
        $end = $endTime === '' ? null : $date->atTime($endTime, $zone);

        return $this->writer->update($entry, $entry->amend($start, $end, $breakMinutes, $mode), AuditAction::Correct, $admin->id, $reason, $now);
    }
}
