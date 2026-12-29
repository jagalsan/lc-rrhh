<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\Exception\TimeEntryNotFoundException;

interface TimeEntryRepository
{
    /** @throws TimeEntryNotFoundException */
    public function get(int $id): TimeEntry;

    /** @throws NoOpenEntryException */
    public function findOpenForUser(int $userId): TimeEntry;

    public function hasOpenEntry(int $userId): bool;

    public function overlaps(int $userId, DateTimeImmutable $from, DateTimeImmutable $to, ?int $exceptEntryId = null): bool;

    public function add(TimeEntry $entry): TimeEntry;

    public function save(TimeEntry $entry): void;
}
