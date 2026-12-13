<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Shared\Domain\Clock;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\AlreadyClockedInException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class ClockIn
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    /** @throws AlreadyClockedInException */
    public function execute(int $userId, EntryMode $mode): TimeEntry
    {
        if ($this->entries->hasOpenEntry($userId)) {
            throw new AlreadyClockedInException();
        }
        $now = $this->clock->now();

        return $this->writer->create(TimeEntry::clockIn($userId, $now, $mode), AuditAction::ClockIn, $userId, AuditReasons::CLOCK_IN, $now);
    }
}
