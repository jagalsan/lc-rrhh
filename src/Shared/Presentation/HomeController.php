<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation;

use LaCochera\Absences\Application\GetVacationBalance;
use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Application\GetClockStatus;
use LaCochera\TimeTracking\Application\GetTimeSummary;
use LaCochera\TimeTracking\Application\ReviewTimeEntries;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;

final class HomeController
{
    public function __construct(
        private readonly GetClockStatus $clockStatus,
        private readonly GetTimeSummary $summary,
        private readonly GetVacationBalance $balance,
        private readonly ListAbsences $absences,
        private readonly ReviewTimeEntries $timeEntries,
        private readonly CorrectionRequests $corrections,
        private readonly TimeEntryQueries $timeQueries,
        private readonly Clock $clock,
        private readonly View $view,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        $now = $this->clock->now();
        $today = LocalDate::of($now);
        $week = Period::containing(Period::WEEK, $today);
        $month = Period::containing(Period::MONTH, $today);
        $byDay = [];
        foreach ($this->timeQueries->betweenDates([$user->id], $week->from, $week->to) as $entry) {
            $byDay[$entry->workDate->toString()][] = $entry;
        }

        return $this->view->render('home/index', [
            'weekDays' => $week->from->through($week->to),
            'weekByDay' => $byDay,
            'now' => $now,
            'status' => $this->clockStatus->execute($user->id),
            'todaySummary' => $this->summary->execute($user, $user->id, $today, $today),
            'weekSummary' => $this->summary->execute($user, $user->id, $week->from, $week->to),
            'monthSummary' => $this->summary->execute($user, $user->id, $month->from, $month->to),
            'balance' => $this->balance->execute($user, $today->year()),
            'pendingRequests' => $user->isAdmin() ? count($this->absences->awaitingDecision($user)) + count($this->timeEntries->pending($user)) + count($this->corrections->pending($user)) : 0,
        ], $user, 'Inicio');
    }
}
