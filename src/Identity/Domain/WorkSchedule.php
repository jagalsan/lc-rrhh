<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class WorkSchedule
{
    public const MINUTES_PER_HOUR = 60;

    /** @param list<int> $workdays ISO weekdays, 1 = Monday */
    public function __construct(
        public readonly float $weeklyHours,
        public readonly array $workdays,
        public readonly ?LocalDate $startDate,
        public readonly ?LocalDate $endDate,
    ) {
    }

    public function isEmployedOn(LocalDate $date): bool
    {
        return ($this->startDate === null || !$date->isBefore($this->startDate))
            && ($this->endDate === null || !$date->isAfter($this->endDate));
    }

    public function isWorkday(LocalDate $date): bool
    {
        return in_array($date->isoWeekday(), $this->workdays, true) && $this->isEmployedOn($date);
    }

    public function minutesPerWorkday(): int
    {
        if ($this->workdays === []) {
            return 0;
        }

        return (int) round($this->weeklyHours * self::MINUTES_PER_HOUR / count($this->workdays));
    }
}
