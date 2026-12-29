<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class Incident
{
    public function __construct(
        public readonly IncidentType $type,
        public readonly int $userId,
        public readonly LocalDate $date,
        public readonly string $detail,
    ) {
    }
}
