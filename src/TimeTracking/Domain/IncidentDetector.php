<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Identity\Domain\WorkSchedule;
use LaCochera\Shared\Domain\LocalDate;

final class IncidentDetector
{
    /**
     * @param list<TimeEntry>      $entries  every entry of the person, including the day before $from
     * @param array<string, float> $daysOff
     *
     * @return list<Incident>
     */
    public static function detect(
        int $userId,
        array $entries,
        WorkSchedule $schedule,
        array $daysOff,
        LocalDate $from,
        LocalDate $to,
        DateTimeImmutable $now,
    ): array {
        $counted = array_values(array_filter($entries, static fn (TimeEntry $e): bool => $e->countsTowardsHours()));

        return [
            ...self::missingEntries($userId, $entries, $schedule, $daysOff, $from, $to, LocalDate::of($now)),
            ...self::openTooLong($userId, $counted, $now),
            ...self::longDays($userId, $counted, $from, $to, $now),
            ...self::shortRests($userId, $counted, $from, $to),
        ];
    }

    /**
     * @param list<TimeEntry>      $entries
     * @param array<string, float> $daysOff
     *
     * @return list<Incident>
     */
    private static function missingEntries(
        int $userId,
        array $entries,
        WorkSchedule $schedule,
        array $daysOff,
        LocalDate $from,
        LocalDate $to,
        LocalDate $today,
    ): array {
        $withEntry = [];
        foreach ($entries as $entry) {
            if ($entry->status !== EntryStatus::Rejected) {
                $withEntry[$entry->workDate->toString()] = true;
            }
        }
        $incidents = [];
        foreach ($from->through($to) as $date) {
            $fullyOff = ($daysOff[$date->toString()] ?? 0.0) >= 1.0;
            if ($date->isBefore($today) && $schedule->isWorkday($date) && !$fullyOff && !isset($withEntry[$date->toString()])) {
                $incidents[] = new Incident(IncidentType::MissingEntry, $userId, $date, 'Día laborable sin fichaje ni ausencia.');
            }
        }

        return $incidents;
    }

    /**
     * @param list<TimeEntry> $entries
     *
     * @return list<Incident>
     */
    private static function openTooLong(int $userId, array $entries, DateTimeImmutable $now): array
    {
        $incidents = [];
        foreach ($entries as $entry) {
            $hoursOpen = ($now->getTimestamp() - $entry->startedAt->getTimestamp()) / 3600;
            if ($entry->isOpen() && $hoursOpen > TimeLimits::OPEN_ENTRY_ALERT_HOURS) {
                $incidents[] = new Incident(IncidentType::OpenTooLong, $userId, $entry->workDate, 'Jornada abierta desde hace más de ' . TimeLimits::OPEN_ENTRY_ALERT_HOURS . ' horas.');
            }
        }

        return $incidents;
    }

    /**
     * @param list<TimeEntry> $entries
     *
     * @return list<Incident>
     */
    private static function longDays(int $userId, array $entries, LocalDate $from, LocalDate $to, DateTimeImmutable $now): array
    {
        $incidents = [];
        foreach (self::groupByDate($entries) as $date => $dayEntries) {
            $minutes = TimeSummaryCalculator::worked($dayEntries, $now);
            $day = LocalDate::fromString((string) $date);
            if ($minutes > TimeLimits::LONG_DAY_MINUTES && !$day->isBefore($from) && !$day->isAfter($to)) {
                $incidents[] = new Incident(IncidentType::LongDay, $userId, $day, sprintf('Jornada de %s (más de 9 h).', Duration::format($minutes)));
            }
        }

        return $incidents;
    }

    /**
     * @param list<TimeEntry> $entries
     *
     * @return list<Incident>
     */
    private static function shortRests(int $userId, array $entries, LocalDate $from, LocalDate $to): array
    {
        $dates = self::groupByDate($entries);
        ksort($dates);
        $incidents = [];
        $previousLastEnd = null;
        foreach ($dates as $date => $dayEntries) {
            $firstStart = min(array_map(static fn (TimeEntry $e): DateTimeImmutable => $e->startedAt, $dayEntries));
            $day = LocalDate::fromString((string) $date);
            if ($previousLastEnd !== null && !$day->isBefore($from) && !$day->isAfter($to)) {
                $restMinutes = intdiv($firstStart->getTimestamp() - $previousLastEnd->getTimestamp(), TimeLimits::SECONDS_PER_MINUTE);
                if ($restMinutes < TimeLimits::MIN_REST_MINUTES) {
                    $incidents[] = new Incident(IncidentType::ShortRest, $userId, $day, sprintf('Solo %s de descanso desde la jornada anterior (mínimo 12 h).', Duration::format(max(0, $restMinutes))));
                }
            }
            $ends = array_filter(array_map(static fn (TimeEntry $e): ?DateTimeImmutable => $e->endedAt, $dayEntries));
            $previousLastEnd = $ends === [] ? null : max($ends);
        }

        return $incidents;
    }

    /**
     * @param list<TimeEntry> $entries
     *
     * @return array<string, non-empty-list<TimeEntry>>
     */
    private static function groupByDate(array $entries): array
    {
        $groups = [];
        foreach ($entries as $entry) {
            $groups[$entry->workDate->toString()][] = $entry;
        }

        return $groups;
    }
}
