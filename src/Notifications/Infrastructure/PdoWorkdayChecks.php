<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Infrastructure;

use DateTimeImmutable;
use LaCochera\Notifications\Domain\NotifiableUser;
use LaCochera\Notifications\Domain\OpenEntry;
use LaCochera\Notifications\Domain\WorkdayChecks;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoWorkdayChecks implements WorkdayChecks
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<NotifiableUser> */
    public function expectedOn(LocalDate $date): array
    {
        $statement = $this->pdo->prepare(
            "SELECT u.id, u.name, u.email FROM users u
             WHERE u.active = 1 AND u.tracks_time = 1
               AND (u.start_date IS NULL OR u.start_date <= :date)
               AND (u.end_date IS NULL OR u.end_date >= :date)
               AND FIND_IN_SET(:weekday, u.workdays)
               AND NOT EXISTS (SELECT 1 FROM holidays h WHERE h.holiday_date = :date)
               AND NOT EXISTS (SELECT 1 FROM absences a
                   WHERE a.user_id = u.id AND a.status = 'approved'
                     AND a.start_date <= :date AND (a.end_date IS NULL OR a.end_date >= :date))"
        );
        $statement->execute(['date' => $date->toString(), 'weekday' => $date->isoWeekday()]);

        return array_values(array_map(
            static fn (array $row): NotifiableUser => new NotifiableUser((int) $row['id'], (string) $row['name'], (string) $row['email']),
            $statement->fetchAll(),
        ));
    }

    public function hasEntryOn(int $userId, LocalDate $date): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM time_entries WHERE user_id = ? AND work_date = ? LIMIT 1');
        $statement->execute([$userId, $date->toString()]);

        return $statement->fetchColumn() !== false;
    }

    public function staleOpenEntries(DateTimeImmutable $cutoff): array
    {
        $statement = $this->pdo->prepare(
            "SELECT e.id, e.work_date, e.started_at, u.id AS user_id, u.name, u.email
             FROM time_entries e JOIN users u ON u.id = e.user_id
             WHERE e.ended_at IS NULL AND e.started_at < ? AND u.active = 1"
        );
        $statement->execute([DatabaseTime::toDatabase($cutoff)]);

        return array_values(array_map(
            static fn (array $row): OpenEntry => new OpenEntry(
                (int) $row['id'],
                new NotifiableUser((int) $row['user_id'], (string) $row['name'], (string) $row['email']),
                LocalDate::fromString((string) $row['work_date']),
                DatabaseTime::fromDatabase((string) $row['started_at']),
            ),
            $statement->fetchAll(),
        ));
    }
}
