<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class Holiday
{
    public function __construct(
        public readonly int $id,
        public readonly LocalDate $date,
        public readonly string $name,
        public readonly HolidayScope $scope,
    ) {
    }
}
