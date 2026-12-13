<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

enum IncidentType: string
{
    case MissingEntry = 'missing_entry';
    case OpenTooLong = 'open_too_long';
    case LongDay = 'long_day';
    case ShortRest = 'short_rest';
}
