<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\PasswordStore;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use PDO;

final class PdoUserRepository implements UserRepository, PasswordStore
{
    private const COLUMNS = 'id, name, username, email, password_hash, must_change_password, tracks_time,
        role, relationship, active, session_version';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByUsername(string $username): User
    {
        return $this->fetchOne('username = ?', $username);
    }

    public function get(int $id): User
    {
        return $this->fetchOne('id = ?', $id);
    }

    public function replacePassword(int $userId, string $passwordHash): int
    {
        $this->pdo->prepare(
            'UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1
             WHERE id = ?'
        )->execute([$passwordHash, $userId]);

        return $this->get($userId)->sessionVersion;
    }

    private function fetchOne(string $condition, string|int $value): User
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . " FROM users WHERE {$condition}");
        $statement->execute([$value]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new UserNotFoundException();
        }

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
        );
    }
}
