<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Identity\Domain\User;

final class RequestAbsence
{
    public function __construct(
        private readonly AbsencePlanner $planner,
        private readonly AbsenceRepository $absences,
        private readonly AbsenceNotifier $notifier,
    ) {
    }

    public function execute(User $person, AbsenceRequest $request): PlannedAbsence
    {
        $planned = $this->planner->plan($person, $request, $person->id, null);
        $saved = $this->absences->add($planned->absence);
        if ($saved->isPending()) {
            $this->notifier->requested($saved);
        }

        return new PlannedAbsence($saved, $planned->warnings);
    }
}
