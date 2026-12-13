<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

final class VacationBalance
{
    public function __construct(
        public readonly int $year,
        public readonly float $entitlement,
        public readonly float $approved,
        public readonly float $pending,
    ) {
    }

    public function available(): float
    {
        return $this->entitlement - $this->approved - $this->pending;
    }
}
