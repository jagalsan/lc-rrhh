<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\FutureWorkdayException;
use LaCochera\TimeTracking\Domain\Exception\OverlappingTimeEntryException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class RegisterPastWorkday
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @throws ReasonRequiredException
     * @throws FutureWorkdayException
     * @throws OverlappingTimeEntryException
     */
    public function execute(
        int $userId,
        LocalDate $date,
        string $startTime,
        string $endTime,
        int $breakMinutes,
        EntryMode $mode,
        string $reason,
    ): TimeEntry {
        $reason = trim($reason);
        if ($reason === '') {
            throw new ReasonRequiredException();
        }
        $now = $this->clock->now();
        $start = $date->atTime($startTime, $now->getTimezone());
        $end = $date->atTime($endTime, $now->getTimezone());
        if ($end > $now) {
            throw new FutureWorkdayException();
        }
        $entry = TimeEntry::manual($userId, $start, $end, $breakMinutes, $mode, $reason);
        if ($this->entries->overlaps($userId, $start, $end)) {
            throw new OverlappingTimeEntryException();
        }

        return $this->writer->create($entry, AuditAction::ManualCreate, $userId, $reason, $now);
    }
}
