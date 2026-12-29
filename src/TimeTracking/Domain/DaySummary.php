<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class DaySummary
{
    /** @param list<TimeEntry> $entries */
    public function __construct(
        public readonly LocalDate $date,
        public readonly array $entries,
        public readonly int $workedMinutes,
        public readonly int $expectedMinutes,
    ) {
    }
}
