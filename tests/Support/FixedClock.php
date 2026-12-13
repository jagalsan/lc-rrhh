<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Shared\Domain\Clock;

final class FixedClock implements Clock
{
    public function __construct(private DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function advanceMinutes(int $minutes): void
    {
        $this->now = $this->now->modify("+{$minutes} minutes");
    }
}
