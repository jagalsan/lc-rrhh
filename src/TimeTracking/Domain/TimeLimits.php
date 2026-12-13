<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

final class TimeLimits
{
    public const OPEN_ENTRY_ALERT_HOURS = 16;
    public const LONG_DAY_MINUTES = 9 * 60;
    public const MIN_REST_MINUTES = 12 * 60;
    public const SECONDS_PER_MINUTE = 60;
}
