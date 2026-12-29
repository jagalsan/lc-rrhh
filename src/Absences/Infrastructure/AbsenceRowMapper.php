<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\DatabaseTime;

final class AbsenceRowMapper
{
    public const ABSENCE_COLUMNS = 'a.id, a.user_id, a.type_id, a.start_date, a.end_date, a.start_half_day, a.end_half_day,
        a.days_count, a.status, a.reason, a.kinship, a.requested_at, a.created_by, a.decided_by, a.decided_at,
        a.decision_note, a.cancellation_requested_at';

    public const TYPE_COLUMNS = 't.id AS t_id, t.name AS t_name, t.color AS t_color, t.day_kind AS t_day_kind, t.paid AS t_paid,
        t.requires_proof AS t_requires_proof, t.requires_approval AS t_requires_approval, t.annual_limit_days AS t_annual_limit_days,
        t.max_days_per_request AS t_max_days_per_request, t.legal_basis AS t_legal_basis, t.hidden_from_peers AS t_hidden_from_peers,
        t.requires_kinship AS t_requires_kinship, t.open_ended AS t_open_ended, t.counts_as_vacation AS t_counts_as_vacation,
        t.active AS t_active, t.sort_order AS t_sort_order';

    /** @param array<string, mixed> $row */
    public static function absence(array $row): Absence
    {
        return new Absence(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['type_id'],
            new DateRange(LocalDate::fromString((string) $row['start_date']), $row['end_date'] === null ? null : LocalDate::fromString((string) $row['end_date'])),
            (bool) $row['start_half_day'],
            (bool) $row['end_half_day'],
            (float) $row['days_count'],
            AbsenceStatus::from((string) $row['status']),
            (string) ($row['reason'] ?? ''),
            $row['kinship'] === null ? null : Kinship::from((string) $row['kinship']),
            DatabaseTime::fromDatabase((string) $row['requested_at']),
            (int) $row['created_by'],
            $row['decided_by'] === null ? null : (int) $row['decided_by'],
            $row['decided_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['decided_at']),
            (string) ($row['decision_note'] ?? ''),
            $row['cancellation_requested_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['cancellation_requested_at']),
        );
    }

    /** @param array<string, mixed> $row columns aliased with the t_ prefix */
    public static function type(array $row): AbsenceType
    {
        return new AbsenceType(
            (int) $row['t_id'],
            (string) $row['t_name'],
            (string) $row['t_color'],
            DayKind::from((string) $row['t_day_kind']),
            (bool) $row['t_paid'],
            (bool) $row['t_requires_proof'],
            (bool) $row['t_requires_approval'],
            $row['t_annual_limit_days'] === null ? null : (float) $row['t_annual_limit_days'],
            $row['t_max_days_per_request'] === null ? null : (float) $row['t_max_days_per_request'],
            (string) ($row['t_legal_basis'] ?? ''),
            (bool) $row['t_hidden_from_peers'],
            (bool) $row['t_requires_kinship'],
            (bool) $row['t_open_ended'],
            (bool) $row['t_counts_as_vacation'],
            (bool) $row['t_active'],
            (int) $row['t_sort_order'],
        );
    }
}
