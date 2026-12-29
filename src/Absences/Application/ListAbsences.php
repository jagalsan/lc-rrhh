<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\AbsenceListItem;
use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Identity\Domain\User;

final class ListAbsences
{
    public function __construct(private readonly AbsenceQueries $queries, private readonly AbsenceTypeRepository $types)
    {
    }

    /** @return list<AbsenceType> */
    public function requestableTypes(): array
    {
        return array_values(array_filter($this->types->all(), static fn (AbsenceType $type): bool => $type->active));
    }

    /** @return list<AbsenceListItem> */
    public function mine(User $person, int $year): array
    {
        return $this->queries->forUser($person->id, $year);
    }

    /** @return list<AbsenceListItem> */
    public function awaitingDecision(User $admin): array
    {
        $admin->assertAdmin();

        return $this->queries->awaitingDecision();
    }
}
