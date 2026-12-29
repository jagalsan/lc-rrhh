<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;

final class ResolveAbsenceCancellation
{
    public function __construct(
        private readonly AbsenceRepository $absences,
        private readonly AbsenceNotifier $notifier,
        private readonly Clock $clock,
    ) {
    }

    public function execute(User $admin, int $absenceId, bool $approved, string $note): Absence
    {
        $admin->assertAdmin();
        $updated = $this->absences->get($absenceId)->resolveCancellation($approved, $admin->id, $this->clock->now(), trim($note));
        $this->absences->save($updated);
        $this->notifier->decided($updated);

        return $updated;
    }
}
