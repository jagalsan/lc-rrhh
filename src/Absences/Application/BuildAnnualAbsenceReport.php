<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\VacationEntitlement;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;

final class BuildAnnualAbsenceReport
{
    public function __construct(private readonly UserAdministration $users, private readonly AbsenceQueries $queries)
    {
    }

    /** @return list<AnnualReportRow> */
    public function execute(User $admin, int $year): array
    {
        $admin->assertAdmin();
        $items = $this->queries->forYear($year);
        $rows = [];
        foreach ($this->users->all() as $person) {
            $daysByType = [];
            $vacationApproved = 0.0;
            $vacationPending = 0.0;
            foreach ($items as $item) {
                if ($item->absence->userId !== $person->id) {
                    continue;
                }
                $status = $item->absence->status;
                if ($status === AbsenceStatus::Approved) {
                    $daysByType[$item->type->name] = ($daysByType[$item->type->name] ?? 0.0) + $item->absence->days;
                }
                if ($item->type->countsAsVacation) {
                    $vacationApproved += $status === AbsenceStatus::Approved ? $item->absence->days : 0.0;
                    $vacationPending += $status === AbsenceStatus::Pending ? $item->absence->days : 0.0;
                }
            }
            $entitlement = VacationEntitlement::forYear($person->vacationDaysPerYear, $person->startDate, $person->endDate, $year);
            $rows[] = new AnnualReportRow($person->name, $entitlement, $vacationApproved, $vacationPending, $daysByType);
        }

        return $rows;
    }
}
