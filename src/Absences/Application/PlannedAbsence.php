<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;

final class PlannedAbsence
{
    /** @param list<string> $warnings */
    public function __construct(public readonly Absence $absence, public readonly array $warnings)
    {
    }
}
