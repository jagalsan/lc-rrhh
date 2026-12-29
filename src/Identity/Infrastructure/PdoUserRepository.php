<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\PasswordStore;
use LaCochera\Identity\Domain\PrivacyNoticeStore;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\SessionInvalidator;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Identity\Domain\UserProfile;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoUserRepository implements UserRepository, PasswordStore, SessionInvalidator, PrivacyNoticeStore, UserAdministration
{
    private const COLUMNS = 'id, name, username, email, password_hash, must_change_password, tracks_time,
        role, relationship, active, session_version, start_date, end_date, weekly_hours, workdays,
        vacation_days_per_year, privacy_accepted_at, hourly_cost_cents';

    public function __construct(private readonly PDO $pdo, private readonly Clock $clock)
    {
    }

    public function findByUsername(string $username): User
    {
        return $this->fetchOne('username = ?', $username);
    }

    public function findByEmail(string $email): User
    {
        return $this->fetchOne('email = ?', $email);
    }

    public function get(int $id): User
    {
        return $this->fetchOne('id = ?', $id);
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT ' . self::COLUMNS . ' FROM users ORDER BY active DESC, name');

        return array_values(array_map($this->hydrate(...), $rows === false ? [] : $rows->fetchAll()));
    }

    public function usernameOrEmailTaken(string $username, string $email, int $exceptUserId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1');
        $statement->execute([$username, $email, $exceptUserId]);

        return $statement->fetchColumn() !== false;
    }

    public function create(string $username, UserProfile $profile): int
    {
        $this->pdo->prepare(
            'INSERT INTO users (name, username, email, tracks_time, role, relationship, weekly_hours, workdays,
                start_date, end_date, vacation_days_per_year, active, hourly_cost_cents, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $profile->name, $username, $profile->email, (int) $profile->tracksTime, $profile->role->value,
            $profile->relationship->value, $profile->weeklyHours, implode(',', $profile->workdays),
            $profile->startDate?->toString(), $profile->endDate?->toString(), $profile->vacationDaysPerYear,
            (int) $profile->active, $profile->hourlyCostCents, DatabaseTime::toDatabase($this->clock->now()),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $userId, UserProfile $profile): void
    {
        $this->pdo->prepare(
            'UPDATE users SET name = ?, email = ?, tracks_time = ?, role = ?, relationship = ?, weekly_hours = ?,
                workdays = ?, start_date = ?, end_date = ?, vacation_days_per_year = ?, active = ?,
                hourly_cost_cents = ?, session_version = session_version + IF(? = 0, 1, 0)
             WHERE id = ?'
        )->execute([
            $profile->name, $profile->email, (int) $profile->tracksTime, $profile->role->value,
            $profile->relationship->value, $profile->weeklyHours, implode(',', $profile->workdays),
            $profile->startDate?->toString(), $profile->endDate?->toString(), $profile->vacationDaysPerYear,
            (int) $profile->active, $profile->hourlyCostCents, (int) $profile->active, $userId,
        ]);
    }

    public function replacePassword(int $userId, string $passwordHash): int
    {
        $this->pdo->prepare(
            'UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1
             WHERE id = ?'
        )->execute([$passwordHash, $userId]);

        return $this->get($userId)->sessionVersion;
    }

    public function invalidateSessions(int $userId): void
    {
        $this->pdo->prepare('UPDATE users SET session_version = session_version + 1 WHERE id = ?')->execute([$userId]);
    }

    public function markAccepted(int $userId, DateTimeImmutable $at): void
    {
        $this->pdo->prepare('UPDATE users SET privacy_accepted_at = ? WHERE id = ?')
            ->execute([DatabaseTime::toDatabase($at), $userId]);
    }

    private function fetchOne(string $condition, string|int $value): User
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . " FROM users WHERE {$condition}");
        $statement->execute([$value]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new UserNotFoundException();
        }

        return $this->hydrate($row);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): User
    {
        return new User(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['username'],
            (string) $row['email'],
            $row['password_hash'] === null ? null : (string) $row['password_hash'],
            (bool) $row['must_change_password'],
            (bool) $row['tracks_time'],
            Role::from((string) $row['role']),
            Relationship::from((string) $row['relationship']),
            (bool) $row['active'],
            (int) $row['session_version'],
            $row['start_date'] === null ? null : LocalDate::fromString((string) $row['start_date']),
            $row['end_date'] === null ? null : LocalDate::fromString((string) $row['end_date']),
            (float) $row['weekly_hours'],
            array_map('intval', explode(',', (string) $row['workdays'])),
            (float) $row['vacation_days_per_year'],
            $row['privacy_accepted_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['privacy_accepted_at']),
            $row['hourly_cost_cents'] === null ? null : (int) $row['hourly_cost_cents'],
        );
    }
}
