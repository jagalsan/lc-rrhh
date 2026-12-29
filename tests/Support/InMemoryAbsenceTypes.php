<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\AbsenceTypeNotFoundException;

final class InMemoryAbsenceTypes implements AbsenceTypeRepository
{
    /** @var array<int, AbsenceType> */
    public array $types = [];

    public function addType(
        string $name,
        DayKind $kind = DayKind::Working,
        ?float $annualLimit = null,
        bool $vacation = false,
        bool $kinship = false,
        bool $openEnded = false,
        bool $requiresApproval = true,
    ): AbsenceType {
        $id = count($this->types) + 1;

        return $this->types[$id] = new AbsenceType($id, $name, '#123456', $kind, true, false, $requiresApproval, $annualLimit, null, '', false, $kinship, $openEnded, $vacation, true, $id);
    }

    public function get(int $id): AbsenceType
    {
        return $this->types[$id] ?? throw new AbsenceTypeNotFoundException();
    }

    public function all(): array
    {
        return array_values($this->types);
    }

    public function save(AbsenceType $type): void
    {
        $this->types[$type->id] = $type;
    }
}
