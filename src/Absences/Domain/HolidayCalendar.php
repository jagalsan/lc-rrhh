<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

interface HolidayCalendar
{
    /** @return list<LocalDate> */
    public function datesBetween(LocalDate $from, LocalDate $to): array;
}
