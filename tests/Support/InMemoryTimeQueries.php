<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\NonWorkingDays;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;

final class InMemoryTimeQueries implements TimeEntryQueries, NonWorkingDays
{
    /** @param list<TimeEntry> $entries
     *  @param array<int, array<string, float>> $daysOff */
    public function __construct(public array $entries = [], public array $daysOff = [])
    {
    }

    public function betweenDates(array $userIds, LocalDate $from, LocalDate $to): array
    {
        return array_values(array_filter($this->entries, static fn (TimeEntry $e): bool => in_array($e->userId, $userIds, true) && !$e->workDate->isBefore($from) && !$e->workDate->isAfter($to)));
    }

    public function pageForUser(int $userId, int $limit, int $offset): array
    {
        return array_slice(array_values(array_filter($this->entries, static fn (TimeEntry $e): bool => $e->userId === $userId)), $offset, $limit);
    }

    public function countForUser(int $userId): int
    {
        return count($this->pageForUser($userId, PHP_INT_MAX, 0));
    }

    public function pendingApproval(): array
    {
        return array_values(array_filter($this->entries, static fn (TimeEntry $e): bool => $e->status === EntryStatus::PendingApproval));
    }

    public function openStartedBefore(DateTimeImmutable $moment): array
    {
        return array_values(array_filter($this->entries, static fn (TimeEntry $e): bool => $e->isOpen() && $e->startedAt < $moment));
    }

    public function forUsers(array $userIds, LocalDate $from, LocalDate $to): array
    {
        $result = [];
        foreach ($userIds as $id) {
            $result[$id] = $this->daysOff[$id] ?? [];
        }

        return $result;
    }
}
