<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;

interface TimeEntryQueries
{
    /**
     * @param list<int> $userIds
     *
     * @return list<TimeEntry> ordered by start
     */
    public function betweenDates(array $userIds, LocalDate $from, LocalDate $to): array;

    /** @return list<TimeEntry> newest first */
    public function pageForUser(int $userId, int $limit, int $offset): array;

    public function countForUser(int $userId): int;

    /** @return list<TimeEntry> */
    public function pendingApproval(): array;

    /** @return list<TimeEntry> */
    public function openStartedBefore(DateTimeImmutable $moment): array;
}
