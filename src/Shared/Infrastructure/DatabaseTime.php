<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;

/** Instants are stored in UTC so daylight saving changes never make a record ambiguous. */
final class DatabaseTime
{
    private const FORMAT = 'Y-m-d H:i:s';

    public static function toDatabase(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }

    public static function fromDatabase(string $value): DateTimeImmutable
    {
        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone(SystemClock::TIMEZONE));
    }
}
