<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceListItem;
use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\Exception\AbsenceNotFoundException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoAbsenceRepository implements AbsenceRepository, AbsenceQueries
{
    /** Open-ended absences are treated as lasting until this date when comparing ranges in SQL. */
    private const FAR_FUTURE = '9999-12-31';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): Absence
    {
        $statement = $this->pdo->prepare('SELECT ' . AbsenceRowMapper::ABSENCE_COLUMNS . ' FROM absences a WHERE a.id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? AbsenceRowMapper::absence($row) : throw new AbsenceNotFoundException();
    }

    public function add(Absence $absence): Absence
    {
        $this->pdo->prepare(
            'INSERT INTO absences (user_id, type_id, start_date, end_date, start_half_day, end_half_day, days_count, status,
                reason, kinship, requested_at, created_by, decided_by, decided_at, decision_note, cancellation_requested_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $absence->userId, $absence->typeId, $absence->range->start->toString(), $absence->range->end?->toString(),
            (int) $absence->startsAtMidday, (int) $absence->endsAtMidday, $absence->days, $absence->status->value,
            $absence->reason, $absence->kinship?->value, DatabaseTime::toDatabase($absence->requestedAt), $absence->createdBy,
            $absence->decidedBy, $this->time($absence->decidedAt), $absence->decisionNote, $this->time($absence->cancellationRequestedAt),
        ]);

        return $absence->withId((int) $this->pdo->lastInsertId());
    }

    public function save(Absence $absence): void
    {
        $this->pdo->prepare(
            'UPDATE absences SET end_date = ?, days_count = ?, status = ?, decided_by = ?, decided_at = ?, decision_note = ?,
                cancellation_requested_at = ? WHERE id = ?'
        )->execute([
            $absence->range->end?->toString(), $absence->days, $absence->status->value, $absence->decidedBy,
            $this->time($absence->decidedAt), $absence->decisionNote, $this->time($absence->cancellationRequestedAt), $absence->id,
        ]);
    }

    public function activeOverlapping(int $userId, DateRange $range): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM absences WHERE user_id = ? AND status IN (?, ?) AND start_date <= ?
               AND COALESCE(end_date, ?) >= ? LIMIT 1'
        );
        $statement->execute([
            $userId, AbsenceStatus::Pending->value, AbsenceStatus::Approved->value,
            $range->end?->toString() ?? self::FAR_FUTURE, self::FAR_FUTURE, $range->start->toString(),
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function daysInYear(int $userId, int $typeId, int $year, AbsenceStatus $status): float
    {
        $statement = $this->pdo->prepare(
            'SELECT COALESCE(SUM(days_count), 0) FROM absences WHERE user_id = ? AND type_id = ? AND status = ? AND YEAR(start_date) = ?'
        );
        $statement->execute([$userId, $typeId, $status->value, $year]);

        return (float) $statement->fetchColumn();
    }

    public function awaitingDecision(): array
    {
        return $this->items('a.status = ? OR (a.status = ? AND a.cancellation_requested_at IS NOT NULL)', [AbsenceStatus::Pending->value, AbsenceStatus::Approved->value], 'a.requested_at');
    }

    public function forUser(int $userId, int $year): array
    {
        return $this->items('a.user_id = ? AND YEAR(a.start_date) = ?', [$userId, $year], 'a.start_date DESC');
    }

    public function forYear(int $year): array
    {
        return $this->items('YEAR(a.start_date) = ?', [$year], 'a.start_date');
    }

    public function approvedForUsers(array $userIds, LocalDate $from, LocalDate $to): array
    {
        if ($userIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($userIds), '?'));
        $statement = $this->pdo->prepare(
            'SELECT ' . AbsenceRowMapper::ABSENCE_COLUMNS . " FROM absences a WHERE a.user_id IN ({$marks}) AND a.status = ?
               AND a.start_date <= ? AND COALESCE(a.end_date, ?) >= ?"
        );
        $statement->execute([...$userIds, AbsenceStatus::Approved->value, $to->toString(), self::FAR_FUTURE, $from->toString()]);

        return array_values(array_map(AbsenceRowMapper::absence(...), $statement->fetchAll()));
    }

    public function overlappingOthers(int $exceptUserId, DateRange $range): array
    {
        return $this->items(
            'a.user_id <> ? AND a.status IN (?, ?) AND a.start_date <= ? AND COALESCE(a.end_date, ?) >= ?',
            [
                $exceptUserId, AbsenceStatus::Pending->value, AbsenceStatus::Approved->value,
                $range->end?->toString() ?? self::FAR_FUTURE, self::FAR_FUTURE, $range->start->toString(),
            ],
            'a.start_date',
        );
    }

    /**
     * @param list<scalar> $parameters
     *
     * @return list<AbsenceListItem>
     */
    private function items(string $condition, array $parameters, string $orderBy): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . AbsenceRowMapper::ABSENCE_COLUMNS . ', u.name AS user_name, ' . AbsenceRowMapper::TYPE_COLUMNS . "
             FROM absences a JOIN users u ON u.id = a.user_id JOIN absence_types t ON t.id = a.type_id
             WHERE {$condition} ORDER BY {$orderBy}"
        );
        $statement->execute($parameters);

        return array_values(array_map(
            static fn (array $row): AbsenceListItem => new AbsenceListItem(AbsenceRowMapper::absence($row), (string) $row['user_name'], AbsenceRowMapper::type($row)),
            $statement->fetchAll(),
        ));
    }

    private function time(?\DateTimeImmutable $moment): ?string
    {
        return $moment === null ? null : DatabaseTime::toDatabase($moment);
    }
}
