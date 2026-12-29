<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;

final class TimeReport
{
    /**
     * @param list<TimeReportDay> $days
     * @param array<string, int>  $monthlyMinutes month (Y-m) => worked minutes
     */
    public function __construct(
        public readonly string $personName,
        public readonly LocalDate $from,
        public readonly LocalDate $to,
        public readonly DateTimeImmutable $generatedAt,
        public readonly array $days,
        public readonly array $monthlyMinutes,
    ) {
    }

    public function totalMinutes(): int
    {
        return array_sum($this->monthlyMinutes);
    }
}
