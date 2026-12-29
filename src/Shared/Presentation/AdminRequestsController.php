<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation;

use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Application\ReviewTimeEntries;

final class AdminRequestsController
{
    public function __construct(
        private readonly ListAbsences $absences,
        private readonly ReviewTimeEntries $timeEntries,
        private readonly CorrectionRequests $corrections,
        private readonly ListUsers $people,
        private readonly View $view,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        $names = [];
        foreach ($this->people->all($user) as $person) {
            $names[$person->id] = $person->name;
        }

        return $this->view->render('admin/requests', [
            'absences' => $this->absences->awaitingDecision($user),
            'entries' => $this->timeEntries->pending($user),
            'corrections' => $this->corrections->pending($user),
            'names' => $names,
        ], $user, 'Solicitudes pendientes');
    }
}
