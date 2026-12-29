<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class CalendarEvent
{
    public function __construct(
        public readonly int $absenceId,
        public readonly int $userId,
        public readonly string $title,
        public readonly ?int $typeId,
        public readonly string $color,
        public readonly bool $pending,
        public readonly LocalDate $start,
        public readonly ?LocalDate $end,
        public readonly string $detail,
    ) {
    }
}
