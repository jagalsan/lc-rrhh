<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

interface AbsenceQueries
{
    /** @return list<AbsenceListItem> pending requests and approved absences with a cancellation request */
    public function awaitingDecision(): array;

    /** @return list<AbsenceListItem> */
    public function forUser(int $userId, int $year): array;

    /** @return list<AbsenceListItem> everyone's absences starting in the year */
    public function forYear(int $year): array;

    /**
     * @param list<int> $userIds
     *
     * @return list<Absence> approved absences that touch the window
     */
    public function approvedForUsers(array $userIds, LocalDate $from, LocalDate $to): array;

    /** @return list<AbsenceListItem> pending or approved absences of other people that touch the range */
    public function overlappingOthers(int $exceptUserId, DateRange $range): array;
}
