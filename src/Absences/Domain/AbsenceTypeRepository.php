<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Absences\Domain\Exception\AbsenceTypeNotFoundException;

interface AbsenceTypeRepository
{
    /** @throws AbsenceTypeNotFoundException */
    public function get(int $id): AbsenceType;

    /** @return list<AbsenceType> */
    public function all(): array;

    /** Creates the type when its id is 0, otherwise updates it. */
    public function save(AbsenceType $type): void;
}
