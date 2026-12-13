<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

enum EntrySource: string
{
    case Clock = 'clock';
    case Manual = 'manual';
}
