<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use LaCochera\Shared\Domain\LocalDate;

interface NonWorkingDays
{
    /**
     * Holidays and approved absences, as the fraction of each date (0.5 or 1.0) the person is off.
     *
     * @param list<int> $userIds
     *
     * @return array<int, array<string, float>> userId => date (Y-m-d) => fraction
     */
    public function forUsers(array $userIds, LocalDate $from, LocalDate $to): array;
}
