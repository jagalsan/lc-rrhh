<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

use LaCochera\Shared\Domain\LocalDate;

/** Hours imputed to a project and service by one person on one day. */
final class Allocation
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly int $projectId,
        public readonly int $serviceId,
        public readonly LocalDate $date,
        public readonly int $minutes,
        public readonly bool $billable,
        public readonly string $note,
    ) {
    }
}
