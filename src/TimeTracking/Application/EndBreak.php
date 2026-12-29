<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Shared\Domain\Clock;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class EndBreak
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    public function execute(int $userId): TimeEntry
    {
        $open = $this->entries->findOpenForUser($userId);
        $now = $this->clock->now();

        return $this->writer->update($open, $open->endBreak($now), AuditAction::BreakEnd, $userId, AuditReasons::BREAK_END, $now);
    }
}
