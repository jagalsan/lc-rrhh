<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

/** Totals for one project in a period: hours, cost and what the client pays (rate or prorated fee). */
final class ProjectTotals
{
    public function __construct(
        public readonly int $projectId,
        public readonly string $projectName,
        public readonly int $billableMinutes,
        public readonly int $nonBillableMinutes,
        public readonly ?int $costCents,
        public readonly ?int $revenueCents,
        public readonly bool $feeBased,
    ) {
    }

    public function totalMinutes(): int
    {
        return $this->billableMinutes + $this->nonBillableMinutes;
    }

    public function marginCents(): ?int
    {
        return $this->costCents === null || $this->revenueCents === null
            ? null
            : $this->revenueCents - $this->costCents;
    }
}
