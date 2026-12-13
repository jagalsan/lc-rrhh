<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Identity\Domain\WorkSchedule;
use LaCochera\Shared\Domain\LocalDate;

final class TimeSummaryCalculator
{
    /**
     * @param list<TimeEntry>      $entries
     * @param array<string, float> $daysOff
     */
    public static function calculate(
        array $entries,
        WorkSchedule $schedule,
        array $daysOff,
        LocalDate $from,
        LocalDate $to,
        DateTimeImmutable $now,
    ): TimeSummary {
        $byDate = [];
        foreach ($entries as $entry) {
            $byDate[$entry->workDate->toString()][] = $entry;
        }

        $days = [];
        foreach ($from->through($to) as $date) {
            $dayEntries = $byDate[$date->toString()] ?? [];
            $expected = ExpectedHours::forDay($schedule, $date, $daysOff);
            if ($dayEntries !== [] || $expected > 0) {
                $days[] = new DaySummary($date, $dayEntries, self::worked($dayEntries, $now), $expected);
            }
        }

        return new TimeSummary($days);
    }

    /** @param list<TimeEntry> $entries */
    public static function worked(array $entries, DateTimeImmutable $now): int
    {
        return array_sum(array_map(
            static fn (TimeEntry $entry): int => $entry->countsTowardsHours() ? $entry->workedMinutes($now) : 0,
            $entries,
        ));
    }
}
