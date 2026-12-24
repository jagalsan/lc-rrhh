<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class UserProfile
{
    /** @param list<int> $workdays */
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly Role $role,
        public readonly Relationship $relationship,
        public readonly bool $tracksTime,
        public readonly float $weeklyHours,
        public readonly array $workdays,
        public readonly ?LocalDate $startDate,
        public readonly ?LocalDate $endDate,
        public readonly float $vacationDaysPerYear,
        public readonly bool $active,
        public readonly ?int $hourlyCostCents = null,
    ) {
    }
}
