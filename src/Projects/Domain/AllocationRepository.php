<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

use LaCochera\Projects\Domain\Exception\AllocationNotFoundException;
use LaCochera\Shared\Domain\LocalDate;

interface AllocationRepository
{
    /** @throws AllocationNotFoundException */
    public function get(int $id): Allocation;

    public function add(Allocation $allocation, int $createdBy): int;

    public function update(Allocation $allocation, int $updatedBy): void;

    public function remove(int $id): void;

    /** @return list<AllocationItem> newest first */
    public function itemsForUser(int $userId, LocalDate $from, LocalDate $to): array;

    /**
     * Aggregated report per project and service; cost and revenue in cents, null when there is no rate.
     *
     * @return list<ProjectReportRow>
     */
    public function reportRows(LocalDate $from, LocalDate $to): array;

    /** @return array<int, int> minutes imputed per user in the range */
    public function minutesByUser(LocalDate $from, LocalDate $to): array;
}
