<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

final class AuditReasons
{
    public const CLOCK_IN = 'Fichaje de entrada';
    public const BREAK_START = 'Inicio de pausa';
    public const BREAK_END = 'Fin de pausa';
    public const CLOCK_OUT = 'Fichaje de salida';
}
