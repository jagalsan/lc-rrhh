<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\NonWorkingDays;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;
use LaCochera\TimeTracking\Domain\TimeSummary;
use LaCochera\TimeTracking\Domain\TimeSummaryCalculator;

final class GetTimeSummary
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TimeEntryQueries $queries,
        private readonly NonWorkingDays $nonWorkingDays,
        private readonly Clock $clock,
    ) {
    }

    /** @throws NotAuthorizedException */
    public function execute(User $viewer, int $userId, LocalDate $from, LocalDate $to): TimeSummary
    {
        if ($viewer->id !== $userId && !$viewer->isAdmin()) {
            throw new NotAuthorizedException();
        }
        $person = $viewer->id === $userId ? $viewer : $this->users->get($userId);
        $entries = $this->queries->betweenDates([$userId], $from, $to);
        $daysOff = $person->tracksTime ? ($this->nonWorkingDays->forUsers([$userId], $from, $to)[$userId] ?? []) : [];

        return TimeSummaryCalculator::calculate($entries, $person->schedule(), $daysOff, $from, $to, $this->clock->now());
    }
}
