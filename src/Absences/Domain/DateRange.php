<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Shared\Domain\LocalDate;

/** An inclusive range of dates; a null end means the range has not ended yet. */
final class DateRange
{
    public function __construct(public readonly LocalDate $start, public readonly ?LocalDate $end)
    {
        if ($end !== null && $end->isBefore($start)) {
            throw new InvalidAbsenceException('La fecha de fin no puede ser anterior a la de inicio.');
        }
    }

    public function overlaps(self $other): bool
    {
        return ($this->end === null || !$other->start->isAfter($this->end))
            && ($other->end === null || !$this->start->isAfter($other->end));
    }

    public function contains(LocalDate $date): bool
    {
        return !$date->isBefore($this->start) && ($this->end === null || !$date->isAfter($this->end));
    }

    /** @return list<LocalDate> the dates of the range clipped to the window */
    public function datesWithin(LocalDate $from, LocalDate $to): array
    {
        $first = $this->start->isBefore($from) ? $from : $this->start;
        $last = $this->end === null || $this->end->isAfter($to) ? $to : $this->end;

        return $first->through($last);
    }
}
