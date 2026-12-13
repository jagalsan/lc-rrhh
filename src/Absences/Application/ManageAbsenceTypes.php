<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Identity\Domain\User;

final class ManageAbsenceTypes
{
    private const COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    public function __construct(private readonly AbsenceTypeRepository $types)
    {
    }

    /** @return list<AbsenceType> */
    public function list(User $admin): array
    {
        $admin->assertAdmin();

        return $this->types->all();
    }

    public function save(User $admin, AbsenceType $type): void
    {
        $admin->assertAdmin();
        if (trim($type->name) === '') {
            throw new InvalidAbsenceException('El tipo necesita un nombre.');
        }
        if (preg_match(self::COLOR_PATTERN, $type->color) !== 1) {
            throw new InvalidAbsenceException('El color debe tener el formato #RRGGBB.');
        }
        $this->types->save($type);
    }
}
