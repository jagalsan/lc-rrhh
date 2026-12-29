<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

enum EntryMode: string
{
    case Office = 'office';
    case Remote = 'remote';
}
