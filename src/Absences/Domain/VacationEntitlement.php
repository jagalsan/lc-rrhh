<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class VacationEntitlement
{
    private const MONTHS_PER_YEAR = 12;
    private const ROUNDING_STEP = 0.5;

    /**
     * Annual days prorated by months worked in the year (a partial month counts by its days), rounded up
     * to the half day so rounding never works against the employee.
     */
    public static function forYear(float $annualDays, ?LocalDate $startDate, ?LocalDate $endDate, int $year): float
    {
        $yearStart = LocalDate::fromString(sprintf('%04d-01-01', $year));
        $yearEnd = LocalDate::fromString(sprintf('%04d-12-31', $year));
        $from = $startDate !== null && $startDate->isAfter($yearStart) ? $startDate : $yearStart;
        $to = $endDate !== null && $endDate->isBefore($yearEnd) ? $endDate : $yearEnd;
        if ($to->isBefore($from)) {
            return 0.0;
        }
        $monthsWorked = 0.0;
        for ($month = 1; $month <= self::MONTHS_PER_YEAR; ++$month) {
            $first = LocalDate::fromString(sprintf('%04d-%02d-01', $year, $month));
            $monthFrom = $from->isAfter($first) ? $from : $first;
            $monthTo = $to->isBefore($first->endOfMonth()) ? $to : $first->endOfMonth();
            if (!$monthTo->isBefore($monthFrom)) {
                $monthsWorked += ($monthFrom->daysUntil($monthTo) + 1) / $first->daysInMonth();
            }
        }
        $days = round($monthsWorked * $annualDays / self::MONTHS_PER_YEAR, 6);

        return ceil($days / self::ROUNDING_STEP) * self::ROUNDING_STEP;
    }
}
