<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;

/** Read port over users, holidays, absences and time entries for the daily checks. */
interface WorkdayChecks
{
    /**
     * Active users expected to work on $date (workday, no holiday, no approved absence).
     *
     * @return list<NotifiableUser>
     */
    public function expectedOn(LocalDate $date): array;

    public function hasEntryOn(int $userId, LocalDate $date): bool;

    /** @return list<OpenEntry> entries still open whose start is older than $cutoff (instant) */
    public function staleOpenEntries(DateTimeImmutable $cutoff): array;
}
