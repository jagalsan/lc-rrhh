<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

/** Expected vs imputed load of one person for a period, plus days absent. */
final class CapacityRow
{
    public function __construct(
        public readonly int $userId,
        public readonly string $userName,
        public readonly int $expectedMinutes,
        public readonly int $allocatedMinutes,
        public readonly float $absenceDays,
    ) {
    }

    public function freeMinutes(): int
    {
        return max(0, $this->expectedMinutes - $this->allocatedMinutes);
    }

    public function isFullyAbsent(): bool
    {
        return $this->absenceDays >= 5.0 || $this->expectedMinutes === 0;
    }

    public function isOverloaded(): bool
    {
        return !$this->isFullyAbsent() && $this->allocatedMinutes >= $this->expectedMinutes;
    }
}
