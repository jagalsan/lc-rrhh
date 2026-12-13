<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

interface HolidayRepository
{
    /** @return list<Holiday> */
    public function forYear(int $year): array;

    /** @return list<Holiday> */
    public function between(LocalDate $from, LocalDate $to): array;

    public function add(LocalDate $date, string $name, HolidayScope $scope): void;

    public function remove(int $id): void;
}
