<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Presentation;

use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\InvalidDateException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Application\CorrectTimeEntry;
use LaCochera\TimeTracking\Application\DecideTimeEntry;
use LaCochera\TimeTracking\Application\GetTimeSummary;
use LaCochera\TimeTracking\Application\ListTimeIncidents;
use LaCochera\TimeTracking\Domain\EntryMode;

final class AdminTimeController
{
    public function __construct(
        private readonly DecideTimeEntry $decide,
        private readonly CorrectTimeEntry $correct,
        private readonly CorrectionRequests $corrections,
        private readonly GetTimeSummary $summary,
        private readonly ListTimeIncidents $incidents,
        private readonly ListUsers $people,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function timesheet(Request $request, User $user): Response
    {
        $people = $this->people->all($user);
        $personId = $request->queryInt('user') ?? $user->id;
        $kind = in_array($request->query('period'), [Period::DAY, Period::MONTH], true) ? $request->query('period') : Period::WEEK;
        $period = Period::containing($kind, $this->date($request->query('date')));
        $summary = $this->summary->execute($user, $personId, $period->from, $period->to);

        return $this->view->render('admin/timesheet', [
            'people' => $people,
            'personId' => $personId,
            'period' => $period,
            'summary' => $summary,
            'now' => $this->clock->now(),
        ], $user, 'Fichajes');
    }

    public function decide(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $request->input('decision') === 'approve'
                ? $this->decide->approve($user, $id, $request->input('note'))
                : $this->decide->reject($user, $id, $request->input('note'));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/requests');
        }

        return $this->forms->success('Hecho. Queda anotado en la auditoría.', '/admin/requests');
    }

    public function decideCorrection(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $request->input('decision') === 'approve'
                ? $this->corrections->approve($user, $id, $request->input('note'))
                : $this->corrections->reject($user, $id, $request->input('note'));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/requests');
        }

        return $this->forms->success('Hecho. Queda anotado en la auditoría.', '/admin/requests');
    }

    public function correct(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $this->correct->execute(
                $user,
                $id,
                LocalDate::fromString($request->input('date')),
                $request->input('start'),
                $request->input('end'),
                max(0, (int) $request->input('break_minutes')),
                EntryMode::tryFrom($request->input('mode')) ?? EntryMode::Office,
                $request->input('reason'),
            );
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/time/entry?id=' . $id);
        }

        return $this->forms->success('Corrección guardada y auditada.', '/time/entry?id=' . $id);
    }

    public function incidents(Request $request, User $user): Response
    {
        $today = LocalDate::of($this->clock->now());
        $from = $request->query('from') === '' ? $today->startOfMonth() : $this->date($request->query('from'));
        $to = $request->query('to') === '' ? $today : $this->date($request->query('to'));

        return $this->view->render('admin/incidents', [
            'from' => $from,
            'to' => $to,
            'incidents' => $this->incidents->execute($user, $from, $to),
            'people' => $this->peopleById($user),
        ], $user, 'Incidencias');
    }

    /** @return array<int, string> */
    private function peopleById(User $admin): array
    {
        $names = [];
        foreach ($this->people->all($admin) as $person) {
            $names[$person->id] = $person->name;
        }

        return $names;
    }

    private function date(string $value): LocalDate
    {
        try {
            return $value === '' ? LocalDate::of($this->clock->now()) : LocalDate::fromString($value);
        } catch (InvalidDateException) {
            return LocalDate::of($this->clock->now());
        }
    }
}
