<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Domain;

use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Shared\Domain\LocalDate;

/** An absence as the calendar query returns it, before privacy rules are applied. */
final class CalendarEntry
{
    public function __construct(
        public readonly int $absenceId,
        public readonly int $userId,
        public readonly string $userName,
        public readonly int $typeId,
        public readonly string $typeName,
        public readonly string $color,
        public readonly bool $typeHiddenFromPeers,
        public readonly AbsenceStatus $status,
        public readonly LocalDate $start,
        public readonly ?LocalDate $end,
        public readonly bool $startsAtMidday,
        public readonly bool $endsAtMidday,
        public readonly string $reason,
    ) {
    }
}
