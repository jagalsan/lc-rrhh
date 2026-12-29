<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Absences\Domain\Holiday;
use LaCochera\Absences\Domain\HolidayRepository;
use LaCochera\Absences\Domain\HolidayScope;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;

final class ManageHolidays
{
    public function __construct(private readonly HolidayRepository $holidays)
    {
    }

    /** @return list<Holiday> */
    public function forYear(User $admin, int $year): array
    {
        $admin->assertAdmin();

        return $this->holidays->forYear($year);
    }

    public function add(User $admin, LocalDate $date, string $name, HolidayScope $scope): void
    {
        $admin->assertAdmin();
        if (trim($name) === '') {
            throw new InvalidAbsenceException('El festivo necesita un nombre.');
        }
        $this->holidays->add($date, trim($name), $scope);
    }

    public function remove(User $admin, int $id): void
    {
        $admin->assertAdmin();
        $this->holidays->remove($id);
    }
}
