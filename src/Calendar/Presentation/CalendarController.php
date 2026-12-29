<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Presentation;

use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Calendar\Application\GetTeamCalendar;
use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class CalendarController
{
    private const DATE_LENGTH = 10;

    public function __construct(
        private readonly GetTeamCalendar $calendar,
        private readonly ListUsers $people,
        private readonly ListAbsences $absences,
        private readonly View $view,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->view->render('calendar/index', [
            'people' => $this->people->team(),
            'types' => $this->absences->requestableTypes(),
        ], $user, 'Calendario del equipo');
    }

    public function events(Request $request, User $user): Response
    {
        try {
            $from = LocalDate::fromString(substr($request->query('start'), 0, self::DATE_LENGTH));
            $to = LocalDate::fromString(substr($request->query('end'), 0, self::DATE_LENGTH))->addDays(-1);
        } catch (DomainException) {
            return Response::json([]);
        }
        $data = $this->calendar->execute($user, $from, $to, $request->queryInt('user'), $request->queryInt('type'));

        $events = [];
        foreach ($data['events'] as $event) {
            $events[] = [
                'id' => (string) $event->absenceId,
                'title' => $event->title,
                'start' => $event->start->toString(),
                'end' => ($event->end ?? $to)->addDays(1)->toString(),
                'allDay' => true,
                'color' => $event->color,
                'classNames' => $event->pending ? ['is-pending'] : [],
                'extendedProps' => ['detail' => $event->detail, 'pending' => $event->pending],
            ];
        }
        foreach ($data['holidays'] as $holiday) {
            $events[] = [
                'start' => $holiday->date->toString(),
                'allDay' => true,
                'display' => 'background',
                'classNames' => ['is-holiday'],
            ];
            $events[] = [
                'title' => 'Festivo: ' . $holiday->name,
                'start' => $holiday->date->toString(),
                'allDay' => true,
                'color' => '#3ED181',
                'textColor' => '#000000',
                'classNames' => ['is-holiday-label'],
            ];
        }

        return Response::json($events);
    }
}
