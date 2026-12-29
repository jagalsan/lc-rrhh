<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

/** Aggregated hours, cost and revenue for one project and service in a period. */
final class ProjectReportRow
{
    public function __construct(
        public readonly int $projectId,
        public readonly string $projectName,
        public readonly string $serviceName,
        public readonly int $billableMinutes,
        public readonly int $nonBillableMinutes,
        public readonly ?int $costCents,
        public readonly ?int $revenueCents,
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
