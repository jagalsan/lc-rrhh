<?php

declare(strict_types=1);

namespace LaCochera\Bootstrap;

use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\HolidayCalendar;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\NonWorkingDays;

/** Adapter that lets TimeTracking read holidays and approved absences without knowing the Absences module. */
final class AbsenceBackedNonWorkingDays implements NonWorkingDays
{
    public function __construct(private readonly HolidayCalendar $holidays, private readonly AbsenceQueries $absences)
    {
    }

    public function forUsers(array $userIds, LocalDate $from, LocalDate $to): array
    {
        $holidayDates = $this->holidays->datesBetween($from, $to);
        $result = [];
        foreach ($userIds as $userId) {
            foreach ($holidayDates as $date) {
                $result[$userId][$date->toString()] = 1.0;
            }
            $result[$userId] ??= [];
        }
        foreach ($this->absences->approvedForUsers($userIds, $from, $to) as $absence) {
            foreach ($absence->range->datesWithin($from, $to) as $date) {
                $key = $date->toString();
                $result[$absence->userId][$key] = max($result[$absence->userId][$key] ?? 0.0, $absence->fractionOffOn($date));
            }
        }

        return $result;
    }
}
