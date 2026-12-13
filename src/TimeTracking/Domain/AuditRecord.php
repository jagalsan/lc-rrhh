<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;

final class AuditRecord
{
    /**
     * @param array<string, scalar|null>|null $old
     * @param array<string, scalar|null>|null $new
     */
    public function __construct(
        public readonly int $entryId,
        public readonly int $changedBy,
        public readonly DateTimeImmutable $changedAt,
        public readonly AuditAction $action,
        public readonly ?array $old,
        public readonly ?array $new,
        public readonly string $reason,
    ) {
    }
}
