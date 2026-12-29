<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Projects\Domain\Allocation;
use LaCochera\Projects\Domain\AllocationItem;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\Exception\AllocationNotFoundException;
use LaCochera\Projects\Domain\ProjectReportRow;
use LaCochera\Shared\Domain\LocalDate;

final class InMemoryAllocations implements AllocationRepository
{
    /** @var array<int, Allocation> */
    private array $allocations = [];
    private int $nextId = 1;

    public function get(int $id): Allocation
    {
        return $this->allocations[$id] ?? throw new AllocationNotFoundException();
    }

    public function add(Allocation $allocation, int $createdBy): int
    {
        $id = $this->nextId++;
        $this->allocations[$id] = new Allocation(
            $id,
            $allocation->userId,
            $allocation->projectId,
            $allocation->serviceId,
            $allocation->date,
            $allocation->minutes,
            $allocation->billable,
            $allocation->note,
        );

        return $id;
    }

    public function update(Allocation $allocation, int $updatedBy): void
    {
        $this->get($allocation->id);
        $this->allocations[$allocation->id] = $allocation;
    }

    public function remove(int $id): void
    {
        unset($this->allocations[$id]);
    }

    /** @return list<AllocationItem> */
    public function itemsForUser(int $userId, LocalDate $from, LocalDate $to): array
    {
        $items = [];
        foreach ($this->allocations as $allocation) {
            if ($allocation->userId === $userId && !$allocation->date->isBefore($from) && !$allocation->date->isAfter($to)) {
                $items[] = new AllocationItem($allocation, 'user-' . $allocation->userId, 'project', 'service', '#FF3D00');
            }
        }

        return $items;
    }

    /** @return list<ProjectReportRow> */
    public function reportRows(LocalDate $from, LocalDate $to): array
    {
        return [];
    }

    /** @return array<int, int> */
    public function minutesByUser(LocalDate $from, LocalDate $to): array
    {
        $minutes = [];
        foreach ($this->allocations as $allocation) {
            if (!$allocation->date->isBefore($from) && !$allocation->date->isAfter($to)) {
                $minutes[$allocation->userId] = ($minutes[$allocation->userId] ?? 0) + $allocation->minutes;
            }
        }

        return $minutes;
    }

    public function count(): int
    {
        return count($this->allocations);
    }
}
