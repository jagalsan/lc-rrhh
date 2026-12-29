<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Shared\Domain\Clock;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class ClockOut
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    /** @throws NoOpenEntryException */
    public function execute(int $userId): TimeEntry
    {
        $open = $this->entries->findOpenForUser($userId);
        $now = $this->clock->now();

        return $this->writer->update($open, $open->clockOut($now), AuditAction::ClockOut, $userId, AuditReasons::CLOCK_OUT, $now);
    }
}
