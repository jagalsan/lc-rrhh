<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

final class TimeSummary
{
    /** @param list<DaySummary> $days */
    public function __construct(public readonly array $days)
    {
    }

    public function workedMinutes(): int
    {
        return array_sum(array_map(static fn (DaySummary $day): int => $day->workedMinutes, $this->days));
    }

    public function expectedMinutes(): int
    {
        return array_sum(array_map(static fn (DaySummary $day): int => $day->expectedMinutes, $this->days));
    }
}
