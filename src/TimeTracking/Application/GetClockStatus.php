<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Shared\Domain\Clock;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;
use LaCochera\TimeTracking\Domain\TimeLimits;

final class GetClockStatus
{
    public function __construct(private readonly TimeEntryRepository $entries, private readonly Clock $clock)
    {
    }

    public function execute(int $userId): ClockStatus
    {
        try {
            $open = $this->entries->findOpenForUser($userId);
        } catch (NoOpenEntryException) {
            return new ClockStatus(null, false);
        }
        $hoursOpen = ($this->clock->now()->getTimestamp() - $open->startedAt->getTimestamp()) / 3600;

        return new ClockStatus($open, $hoursOpen > TimeLimits::OPEN_ENTRY_ALERT_HOURS);
    }
}
