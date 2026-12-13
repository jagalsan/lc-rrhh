<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;

final class TimeReportBuilder
{
    /** @param list<TimeEntry> $entries */
    public static function build(string $personName, array $entries, LocalDate $from, LocalDate $to, DateTimeImmutable $now): TimeReport
    {
        $byDate = [];
        foreach ($entries as $entry) {
            if ($entry->countsTowardsHours()) {
                $byDate[$entry->workDate->toString()][] = $entry;
            }
        }
        ksort($byDate);

        $days = [];
        $monthly = [];
        foreach ($byDate as $date => $dayEntries) {
            $worked = TimeSummaryCalculator::worked($dayEntries, $now);
            $days[] = new TimeReportDay(LocalDate::fromString((string) $date), $dayEntries, $worked);
            $month = substr((string) $date, 0, 7);
            $monthly[$month] = ($monthly[$month] ?? 0) + $worked;
        }

        return new TimeReport($personName, $from, $to, $now, $days, $monthly);
    }
}
