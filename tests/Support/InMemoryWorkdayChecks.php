<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Notifications\Domain\NotifiableUser;
use LaCochera\Notifications\Domain\OpenEntry;
use LaCochera\Notifications\Domain\WorkdayChecks;
use LaCochera\Shared\Domain\LocalDate;

final class InMemoryWorkdayChecks implements WorkdayChecks
{
    /** @var list<NotifiableUser> */
    public array $expected = [];

    /** @var list<int> user ids that already have an entry today */
    public array $withEntries = [];

    /** @var list<OpenEntry> */
    public array $stale = [];

    /** @return list<NotifiableUser> */
    public function expectedOn(LocalDate $date): array
    {
        return $this->expected;
    }

    public function hasEntryOn(int $userId, LocalDate $date): bool
    {
        return in_array($userId, $this->withEntries, true);
    }

    public function staleOpenEntries(DateTimeImmutable $cutoff): array
    {
        return array_values(array_filter(
            $this->stale,
            static fn (OpenEntry $e): bool => $e->startedAt < $cutoff,
        ));
    }
}
