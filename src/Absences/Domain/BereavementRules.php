<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

/** Art. 37.3.b ET as configured for the company; the figures are constants because the law changes rarely and in one place. */
final class BereavementRules
{
    public const FIRST_DEGREE_WORKING_DAYS = 10;
    public const OTHER_RELATIVE_WORKING_DAYS = 3;
    public const OTHER_RELATIVE_WITH_TRAVEL_WORKING_DAYS = 5;
    public const START_DEADLINE_WEEKS = 4;

    public static function maxWorkingDays(Kinship $kinship, bool $withTravel): int
    {
        if ($kinship->isFirstDegreeOrSpouse()) {
            return self::FIRST_DEGREE_WORKING_DAYS;
        }

        return $withTravel ? self::OTHER_RELATIVE_WITH_TRAVEL_WORKING_DAYS : self::OTHER_RELATIVE_WORKING_DAYS;
    }
}
