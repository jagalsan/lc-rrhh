<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Domain;

use LaCochera\Absences\Domain\AbsenceStatus;

/** Privacy rule: sensitive absence types (sick leave, bereavement, hospitalisation) show as "Ausente" to peers. */
final class AbsenceVisibility
{
    public const MASKED_LABEL = 'Ausente';
    public const MASKED_COLOR = '#9a9a9a';

    public static function forViewer(CalendarEntry $entry, int $viewerId, bool $viewerIsAdmin): CalendarEvent
    {
        $seesDetail = $viewerIsAdmin || $entry->userId === $viewerId;
        $masked = $entry->typeHiddenFromPeers && !$seesDetail;
        $label = $masked ? self::MASKED_LABEL : $entry->typeName;

        return new CalendarEvent(
            $entry->absenceId,
            $entry->userId,
            $entry->userName . ' · ' . $label,
            $masked ? null : $entry->typeId,
            $masked ? self::MASKED_COLOR : $entry->color,
            $entry->status === AbsenceStatus::Pending,
            $entry->start,
            $entry->end,
            $seesDetail ? $entry->reason : '',
        );
    }
}
