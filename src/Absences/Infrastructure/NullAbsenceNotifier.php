<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceNotifier;

final class NullAbsenceNotifier implements AbsenceNotifier
{
    public function requested(Absence $absence): void
    {
    }

    public function cancellationRequested(Absence $absence): void
    {
    }

    public function decided(Absence $absence): void
    {
    }
}
