<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;

final class DecideAbsence
{
    public function __construct(
        private readonly AbsenceRepository $absences,
        private readonly AbsenceNotifier $notifier,
        private readonly Clock $clock,
    ) {
    }

    public function approve(User $admin, int $absenceId, string $note): Absence
    {
        $admin->assertAdmin();
        $decided = $this->absences->get($absenceId)->approve($admin->id, $this->clock->now(), trim($note));

        return $this->store($decided);
    }

    public function reject(User $admin, int $absenceId, string $note): Absence
    {
        $admin->assertAdmin();
        if (trim($note) === '') {
            throw new InvalidAbsenceException('Indica el motivo del rechazo.');
        }
        $decided = $this->absences->get($absenceId)->reject($admin->id, $this->clock->now(), trim($note));

        return $this->store($decided);
    }

    private function store(Absence $decided): Absence
    {
        $this->absences->save($decided);
        $this->notifier->decided($decided);

        return $decided;
    }
}
