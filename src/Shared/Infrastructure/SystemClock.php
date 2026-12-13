<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Shared\Domain\Clock;

final class SystemClock implements Clock
{
    public const TIMEZONE = 'Europe/Madrid';

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE));
    }
}
