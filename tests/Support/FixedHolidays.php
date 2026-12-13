<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Absences\Domain\HolidayCalendar;
use LaCochera\Shared\Domain\LocalDate;

final class FixedHolidays implements HolidayCalendar
{
    /** @param list<LocalDate> $holidays */
    public function __construct(public array $holidays = [])
    {
    }

    public function datesBetween(LocalDate $from, LocalDate $to): array
    {
        return array_values(array_filter($this->holidays, static fn (LocalDate $d): bool => !$d->isBefore($from) && !$d->isAfter($to)));
    }
}
