<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

enum DayKind: string
{
    case Natural = 'natural';
    case Working = 'working';
}
