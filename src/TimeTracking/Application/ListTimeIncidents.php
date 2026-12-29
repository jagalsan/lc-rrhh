<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\Incident;
use LaCochera\TimeTracking\Domain\IncidentDetector;
use LaCochera\TimeTracking\Domain\NonWorkingDays;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;

final class ListTimeIncidents
{
    public function __construct(
        private readonly UserAdministration $users,
        private readonly TimeEntryQueries $queries,
        private readonly NonWorkingDays $nonWorkingDays,
        private readonly Clock $clock,
    ) {
    }

    /** @return list<Incident> only for people with time tracking enabled */
    public function execute(User $admin, LocalDate $from, LocalDate $to): array
    {
        $admin->assertAdmin();
        $tracked = array_values(array_filter($this->users->all(), static fn (User $u): bool => $u->tracksTime && $u->active));
        $ids = array_map(static fn (User $u): int => $u->id, $tracked);
        if ($ids === []) {
            return [];
        }
        $entries = $this->queries->betweenDates($ids, $from->addDays(-1), $to);
        $daysOff = $this->nonWorkingDays->forUsers($ids, $from, $to);
        $now = $this->clock->now();

        $incidents = [];
        foreach ($tracked as $user) {
            $own = array_values(array_filter($entries, static fn ($e): bool => $e->userId === $user->id));
            $incidents = [...$incidents, ...IncidentDetector::detect($user->id, $own, $user->schedule(), $daysOff[$user->id] ?? [], $from, $to, $now)];
        }
        usort($incidents, static fn (Incident $a, Incident $b): int => $b->date->compareTo($a->date));

        return $incidents;
    }
}
