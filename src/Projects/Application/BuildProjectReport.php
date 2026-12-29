<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\ProjectReportRow;
use LaCochera\Projects\Domain\ProjectRepository;
use LaCochera\Projects\Domain\ProjectTotals;
use LaCochera\Shared\Domain\LocalDate;

/** Profitability per project and service: billable hours, cost and revenue. Admin only. */
final class BuildProjectReport
{
    public function __construct(
        private readonly AllocationRepository $allocations,
        private readonly ProjectRepository $projects,
    ) {
    }

    /** @return array{rows: list<ProjectReportRow>, totals: list<ProjectTotals>} */
    public function execute(User $admin, LocalDate $from, LocalDate $to): array
    {
        $admin->assertAdmin();
        $rows = $this->allocations->reportRows($from, $to);
        $projects = [];
        foreach ($this->projects->all() as $project) {
            $projects[$project->id] = $project;
        }
        $totals = [];
        foreach ($rows as $row) {
            $project = $projects[$row->projectId] ?? null;
            $fee = $project === null || $project->hourlyRateCents !== null ? null : $this->proratedFee($project, $from, $to);
            $current = $totals[$row->projectId] ??= [
                'name' => $row->projectName, 'billable' => 0, 'nonBillable' => 0, 'cost' => 0, 'revenue' => 0,
                'costKnown' => true, 'revenueCents' => $fee ?? 0, 'revenueKnown' => $fee !== null || $row->revenueCents !== null,
                'rateBased' => $fee === null,
            ];
            $current['billable'] += $row->billableMinutes;
            $current['nonBillable'] += $row->nonBillableMinutes;
            $current['costKnown'] = $current['costKnown'] && $row->costCents !== null;
            $current['cost'] += $row->costCents ?? 0;
            if ($fee === null) {
                $current['revenueCents'] += $row->revenueCents ?? 0;
                $current['revenueKnown'] = $current['revenueKnown'] && $row->revenueCents !== null;
            }
            $totals[$row->projectId] = $current;
        }

        return [
            'rows' => $rows,
            'totals' => array_map(
                static fn (int $id, array $t): ProjectTotals => new ProjectTotals(
                    $id,
                    $t['name'],
                    $t['billable'],
                    $t['nonBillable'],
                    $t['costKnown'] ? $t['cost'] : null,
                    $t['revenueKnown'] ? $t['revenueCents'] : null,
                    !$t['rateBased'],
                ),
                array_keys($totals),
                array_values($totals),
            ),
        ];
    }

    /** Fee share for the days covered by the period within its month. */
    private function proratedFee(Project $project, LocalDate $from, LocalDate $to): ?int
    {
        if ($project->monthlyFeeCents === null) {
            return null;
        }
        $covered = $from->daysUntil($to) + 1;

        return (int) round($project->monthlyFeeCents * $covered / $from->daysInMonth());
    }
}
