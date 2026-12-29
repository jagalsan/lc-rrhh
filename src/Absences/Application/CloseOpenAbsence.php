<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\DayCounter;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Absences\Domain\HolidayCalendar;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;

final class CloseOpenAbsence
{
    public function __construct(
        private readonly AbsenceRepository $absences,
        private readonly AbsenceTypeRepository $types,
        private readonly HolidayCalendar $holidays,
    ) {
    }

    public function execute(User $admin, int $absenceId, LocalDate $end): Absence
    {
        $admin->assertAdmin();
        $absence = $this->absences->get($absenceId);
        if ($absence->range->end !== null) {
            throw new InvalidAbsenceException('Esta ausencia ya tiene fecha de fin.');
        }
        $range = new DateRange($absence->range->start, $end);
        $kind = $this->types->get($absence->typeId)->dayKind;
        $holidays = $kind === DayKind::Working ? $this->holidays->datesBetween($range->start, $end) : [];
        $closed = $absence->closeAt($end, DayCounter::count($range, $kind, $absence->startsAtMidday, false, $holidays));
        $this->absences->save($closed);

        return $closed;
    }
}
