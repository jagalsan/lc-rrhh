<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Application;

use LaCochera\Absences\Domain\Holiday;
use LaCochera\Absences\Domain\HolidayRepository;
use LaCochera\Calendar\Domain\AbsenceVisibility;
use LaCochera\Calendar\Domain\CalendarEvent;
use LaCochera\Calendar\Domain\CalendarQueries;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;

final class GetTeamCalendar
{
    public function __construct(private readonly CalendarQueries $queries, private readonly HolidayRepository $holidays)
    {
    }

    /** @return array{events: list<CalendarEvent>, holidays: list<Holiday>} */
    public function execute(User $viewer, LocalDate $from, LocalDate $to, ?int $userId, ?int $typeId): array
    {
        $events = array_map(
            static fn ($entry): CalendarEvent => AbsenceVisibility::forViewer($entry, $viewer->id, $viewer->isAdmin()),
            $this->queries->absencesBetween($from, $to, $userId),
        );
        if ($typeId !== null) {
            $events = array_filter($events, static fn (CalendarEvent $e): bool => $e->typeId === $typeId);
        }

        return ['events' => array_values($events), 'holidays' => $this->holidays->between($from, $to)];
    }
}
