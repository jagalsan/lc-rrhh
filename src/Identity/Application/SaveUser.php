<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\Exception\InvalidUserDataException;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Identity\Domain\Username;
use LaCochera\Identity\Domain\UserProfile;

final class SaveUser
{
    private const MAX_WEEKLY_HOURS = 60.0;
    private const MAX_VACATION_DAYS = 60.0;
    private const ISO_WEEKDAYS = [1, 2, 3, 4, 5, 6, 7];

    public function __construct(private readonly UserAdministration $users)
    {
    }

    /** @return int the new user id */
    public function create(User $admin, UserProfile $profile, string $username): int
    {
        $admin->assertAdmin();
        $username = $username === '' ? Username::fromName($profile->name) : mb_strtolower(trim($username));
        $this->assertValid($profile, 0, $username);

        return $this->users->create($username, $profile);
    }

    public function update(User $admin, int $userId, UserProfile $profile): void
    {
        $admin->assertAdmin();
        $this->assertValid($profile, $userId, null);
        $this->assertAnotherActiveAdminRemains($userId, $profile);
        $this->users->updateProfile($userId, $profile);
    }

    private function assertValid(UserProfile $profile, int $userId, ?string $username): void
    {
        if (trim($profile->name) === '') {
            throw new InvalidUserDataException('El nombre es obligatorio.');
        }
        if (filter_var($profile->email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidUserDataException('El email no es válido.');
        }
        if ($username !== null && !Username::isWellFormed($username)) {
            throw new InvalidUserDataException('El usuario debe tener la forma lc.nombre, en minúsculas y sin acentos.');
        }
        if ($this->users->usernameOrEmailTaken($username ?? '', $profile->email, $userId)) {
            throw new InvalidUserDataException('Ya existe una persona con ese usuario o email.');
        }
        if ($profile->weeklyHours < 0 || $profile->weeklyHours > self::MAX_WEEKLY_HOURS) {
            throw new InvalidUserDataException('La jornada semanal debe estar entre 0 y ' . (int) self::MAX_WEEKLY_HOURS . ' horas.');
        }
        if ($profile->vacationDaysPerYear < 0 || $profile->vacationDaysPerYear > self::MAX_VACATION_DAYS) {
            throw new InvalidUserDataException('Los días de vacaciones deben estar entre 0 y ' . (int) self::MAX_VACATION_DAYS . '.');
        }
        if ($profile->hourlyCostCents !== null && $profile->hourlyCostCents < 0) {
            throw new InvalidUserDataException('El coste por hora no puede ser negativo.');
        }
        if ($profile->workdays === [] || array_diff($profile->workdays, self::ISO_WEEKDAYS) !== []) {
            throw new InvalidUserDataException('Elige al menos un día laborable.');
        }
        if ($profile->startDate !== null && $profile->endDate !== null && $profile->endDate->isBefore($profile->startDate)) {
            throw new InvalidUserDataException('La fecha de baja no puede ser anterior a la de alta.');
        }
    }

    private function assertAnotherActiveAdminRemains(int $userId, UserProfile $profile): void
    {
        if ($profile->active && $profile->role === Role::Admin) {
            return;
        }
        foreach ($this->users->all() as $other) {
            if ($other->id !== $userId && $other->active && $other->isAdmin()) {
                return;
            }
        }
        throw new InvalidUserDataException('Tiene que quedar al menos un admin activo.');
    }
}
