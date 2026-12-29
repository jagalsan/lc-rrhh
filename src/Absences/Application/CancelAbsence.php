<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\NotAuthorizedException;

/** A pending request is withdrawn straight away; an approved one can only ask for cancellation. */
final class CancelAbsence
{
    public function __construct(
        private readonly AbsenceRepository $absences,
        private readonly AbsenceNotifier $notifier,
        private readonly Clock $clock,
    ) {
    }

    public function execute(User $person, int $absenceId): Absence
    {
        $absence = $this->absences->get($absenceId);
        if ($absence->userId !== $person->id) {
            throw new NotAuthorizedException();
        }
        if ($absence->isPending()) {
            $updated = $absence->cancelWhilePending();
            $this->absences->save($updated);

            return $updated;
        }
        $updated = $absence->requestCancellation($this->clock->now());
        $this->absences->save($updated);
        $this->notifier->cancellationRequested($updated);

        return $updated;
    }
}
