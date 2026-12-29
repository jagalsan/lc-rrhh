<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

final class AbsenceType
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $color,
        public readonly DayKind $dayKind,
        public readonly bool $paid,
        public readonly bool $requiresProof,
        public readonly bool $requiresApproval,
        public readonly ?float $annualLimitDays,
        public readonly ?float $maxDaysPerRequest,
        public readonly string $legalBasis,
        public readonly bool $hiddenFromPeers,
        public readonly bool $requiresKinship,
        public readonly bool $openEnded,
        public readonly bool $countsAsVacation,
        public readonly bool $active,
        public readonly int $sortOrder,
    ) {
    }
}
