<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use LaCochera\Shared\Domain\LocalDate;

final class VacationNoticePolicy
{
    public const MINIMUM_NOTICE_MONTHS = 2;

    public static function isShortNotice(LocalDate $start, LocalDate $today): bool
    {
        $limit = $today->addMonths(self::MINIMUM_NOTICE_MONTHS);

        return $start->isBefore($limit);
    }
}
