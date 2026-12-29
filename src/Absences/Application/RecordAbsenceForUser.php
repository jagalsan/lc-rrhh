<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;

final class RecordAbsenceForUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AbsencePlanner $planner,
        private readonly AbsenceRepository $absences,
        private readonly AbsenceNotifier $notifier,
    ) {
    }

    public function execute(User $admin, int $personId, AbsenceRequest $request): PlannedAbsence
    {
        $admin->assertAdmin();
        $person = $this->users->get($personId);
        $planned = $this->planner->plan($person, $request, $admin->id, $admin->id);
        $saved = $this->absences->add($planned->absence);
        if ($person->id !== $admin->id) {
            $this->notifier->decided($saved);
        }

        return new PlannedAbsence($saved, $planned->warnings);
    }
}
