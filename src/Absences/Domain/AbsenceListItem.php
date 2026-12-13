<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

/** Read model: an absence together with the names needed to show it, loaded in one query. */
final class AbsenceListItem
{
    public function __construct(
        public readonly Absence $absence,
        public readonly string $userName,
        public readonly AbsenceType $type,
    ) {
    }
}
