<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

final class AnnualReportRow
{
    /** @param array<string, float> $daysByType approved days per absence type name */
    public function __construct(
        public readonly string $personName,
        public readonly float $vacationEntitlement,
        public readonly float $vacationApproved,
        public readonly float $vacationPending,
        public readonly array $daysByType,
    ) {
    }

    public function vacationAvailable(): float
    {
        return $this->vacationEntitlement - $this->vacationApproved - $this->vacationPending;
    }
}
