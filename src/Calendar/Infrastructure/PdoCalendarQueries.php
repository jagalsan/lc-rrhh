<?php

declare(strict_types=1);

namespace LaCochera\Calendar\Infrastructure;

use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Calendar\Domain\CalendarEntry;
use LaCochera\Calendar\Domain\CalendarQueries;
use LaCochera\Shared\Domain\LocalDate;
use PDO;

final class PdoCalendarQueries implements CalendarQueries
{
    private const FAR_FUTURE = '9999-12-31';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function absencesBetween(LocalDate $from, LocalDate $to, ?int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.user_id, u.name AS user_name, t.id AS type_id, t.name AS type_name, t.color, t.hidden_from_peers,
                    a.status, a.start_date, a.end_date, a.start_half_day, a.end_half_day, a.reason
             FROM absences a JOIN users u ON u.id = a.user_id JOIN absence_types t ON t.id = a.type_id
             WHERE a.status IN (?, ?) AND a.start_date <= ? AND COALESCE(a.end_date, ?) >= ?
               AND (? IS NULL OR a.user_id = ?)
             ORDER BY a.start_date, u.name'
        );
        $statement->execute([
            AbsenceStatus::Pending->value, AbsenceStatus::Approved->value, $to->toString(), self::FAR_FUTURE,
            $from->toString(), $userId, $userId,
        ]);

        return array_values(array_map(static fn (array $row): CalendarEntry => new CalendarEntry(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['user_name'],
            (int) $row['type_id'],
            (string) $row['type_name'],
            (string) $row['color'],
            (bool) $row['hidden_from_peers'],
            AbsenceStatus::from((string) $row['status']),
            LocalDate::fromString((string) $row['start_date']),
            $row['end_date'] === null ? null : LocalDate::fromString((string) $row['end_date']),
            (bool) $row['start_half_day'],
            (bool) $row['end_half_day'],
            (string) ($row['reason'] ?? ''),
        ), $statement->fetchAll()));
    }
}
