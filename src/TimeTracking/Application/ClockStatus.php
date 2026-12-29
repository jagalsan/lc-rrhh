<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\TimeTracking\Domain\TimeEntry;

final class ClockStatus
{
    /** @param TimeEntry|null $openEntry null when the person is not clocked in */
    public function __construct(
        public readonly ?TimeEntry $openEntry,
        public readonly bool $openTooLong,
    ) {
    }
}
