<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\VacationBalance;
use LaCochera\Absences\Domain\VacationEntitlement;
use LaCochera\Identity\Domain\User;

final class GetVacationBalance
{
    public function __construct(
        private readonly AbsenceTypeRepository $types,
        private readonly AbsenceRepository $absences,
    ) {
    }

    public function execute(User $person, int $year): VacationBalance
    {
        $entitlement = VacationEntitlement::forYear($person->vacationDaysPerYear, $person->startDate, $person->endDate, $year);
        $vacation = array_values(array_filter($this->types->all(), static fn (AbsenceType $t): bool => $t->countsAsVacation));
        if ($vacation === []) {
            return new VacationBalance($year, $entitlement, 0.0, 0.0);
        }

        return new VacationBalance(
            $year,
            $entitlement,
            $this->absences->daysInYear($person->id, $vacation[0]->id, $year, AbsenceStatus::Approved),
            $this->absences->daysInYear($person->id, $vacation[0]->id, $year, AbsenceStatus::Pending),
        );
    }
}
