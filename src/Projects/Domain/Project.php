<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

final class Project
{
    /** @param int|null $hourlyRateCents what the client pays per hour; null when it is not billed by the hour */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $clientName,
        public readonly bool $internal,
        public readonly string $color,
        public readonly ?int $hourlyRateCents,
        public readonly bool $active,
        public readonly int $sortOrder = 0,
        public readonly ?int $monthlyFeeCents = null,
    ) {
    }
}
