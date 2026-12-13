<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Shared\Domain\LocalDate;

final class DayCounter
{
    private const HALF_DAY = 0.5;

    /** @param list<LocalDate> $holidays */
    public static function count(DateRange $range, DayKind $kind, bool $startsAtMidday, bool $endsAtMidday, array $holidays): float
    {
        if ($range->end === null) {
            throw new InvalidAbsenceException('No se pueden contar los días de un periodo sin fecha de fin.');
        }
        $holidayKeys = array_flip(array_map(static fn (LocalDate $d): string => $d->toString(), $holidays));
        $counts = static fn (LocalDate $day): bool => $kind === DayKind::Natural
            || (!$day->isWeekend() && !isset($holidayKeys[$day->toString()]));

        $days = array_values(array_filter($range->start->through($range->end), $counts));
        $total = (float) count($days);
        if ($range->start->equals($range->end)) {
            return $total > 0 && ($startsAtMidday || $endsAtMidday) ? self::HALF_DAY : $total;
        }
        if ($startsAtMidday && $counts($range->start)) {
            $total -= self::HALF_DAY;
        }
        if ($endsAtMidday && $counts($range->end)) {
            $total -= self::HALF_DAY;
        }

        return $total;
    }
}
