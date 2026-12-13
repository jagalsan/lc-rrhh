<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Kinship;
use LaCochera\Shared\Domain\LocalDate;

final class AbsenceRequest
{
    public function __construct(
        public readonly int $typeId,
        public readonly LocalDate $start,
        public readonly ?LocalDate $end,
        public readonly bool $startsAtMidday,
        public readonly bool $endsAtMidday,
        public readonly string $reason,
        public readonly ?Kinship $kinship = null,
        public readonly bool $withTravel = false,
    ) {
    }
}
