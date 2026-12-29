<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Domain;

use LaCochera\Shared\Domain\LocalDate;

interface CalendarQueries
{
    /** @return list<CalendarEntry> pending and approved absences touching the window */
    public function absencesBetween(LocalDate $from, LocalDate $to, ?int $userId): array;
}
