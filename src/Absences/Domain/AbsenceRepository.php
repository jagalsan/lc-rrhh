<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Absences\Domain\Exception\AbsenceNotFoundException;

interface AbsenceRepository
{
    /** @throws AbsenceNotFoundException */
    public function get(int $id): Absence;

    public function add(Absence $absence): Absence;

    public function save(Absence $absence): void;

    /** Pending and approved absences of the person that overlap the range. */
    public function activeOverlapping(int $userId, DateRange $range): bool;

    /** Sum of days of active absences of a type, attributed to the year in which they start. */
    public function daysInYear(int $userId, int $typeId, int $year, AbsenceStatus $status): float;
}
