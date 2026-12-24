<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\ProjectReportRow;
use LaCochera\Shared\Domain\LocalDate;

/** Profitability per project and service: billable hours, cost and revenue. Admin only. */
final class BuildProjectReport
{
    public function __construct(private readonly AllocationRepository $allocations)
    {
    }

    /** @return list<ProjectReportRow> */
    public function execute(User $admin, LocalDate $from, LocalDate $to): array
    {
        $admin->assertAdmin();

        return $this->allocations->reportRows($from, $to);
    }
}
