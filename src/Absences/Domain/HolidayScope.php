<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

enum HolidayScope: string
{
    case National = 'national';
    case Andalucia = 'andalucia';
    case Local = 'local';
}
