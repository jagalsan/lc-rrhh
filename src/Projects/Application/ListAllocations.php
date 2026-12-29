<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\AllocationItem;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;

final class ListAllocations
{
    public function __construct(private readonly AllocationRepository $allocations)
    {
    }

    /** @return array{items: list<AllocationItem>, billableMinutes: int, nonBillableMinutes: int} */
    public function execute(User $actor, int $userId, LocalDate $from, LocalDate $to): array
    {
        if ($userId !== $actor->id && !$actor->isAdmin()) {
            throw new NotAuthorizedException('Solo puedes ver tus propias imputaciones.');
        }
        $items = $this->allocations->itemsForUser($userId, $from, $to);
        $billable = 0;
        $nonBillable = 0;
        foreach ($items as $item) {
            if ($item->allocation->billable) {
                $billable += $item->allocation->minutes;
            } else {
                $nonBillable += $item->allocation->minutes;
            }
        }

        return ['items' => $items, 'billableMinutes' => $billable, 'nonBillableMinutes' => $nonBillable];
    }
}
