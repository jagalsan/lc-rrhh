<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use LaCochera\Identity\Domain\WorkSchedule;
use LaCochera\Shared\Domain\LocalDate;

final class ExpectedHours
{
    /** @param array<string, float> $daysOff */
    public static function forDay(WorkSchedule $schedule, LocalDate $date, array $daysOff): int
    {
        if (!$schedule->isWorkday($date)) {
            return 0;
        }

        return (int) round($schedule->minutesPerWorkday() * (1 - ($daysOff[$date->toString()] ?? 0.0)));
    }

    /** @param array<string, float> $daysOff */
    public static function minutes(WorkSchedule $schedule, LocalDate $from, LocalDate $to, array $daysOff): int
    {
        return array_sum(array_map(
            static fn (LocalDate $date): int => self::forDay($schedule, $date, $daysOff),
            $from->through($to),
        ));
    }
}
