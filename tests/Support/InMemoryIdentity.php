<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\LoginAttemptLog;
use LaCochera\Identity\Domain\PasswordHasher;
use LaCochera\Identity\Domain\PasswordStore;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;

final class InMemoryIdentity implements UserRepository, PasswordStore, LoginAttemptLog, PasswordHasher
{
    /** @var array<int, User> */
    private array $users = [];
    /** @var list<array{login: string, ip: string, succeeded: bool, at: DateTimeImmutable}> */
    private array $attempts = [];

    public function add(string $username, ?string $plainPassword, bool $active = true, int $id = 1): User
    {
        $user = new User(
            $id,
            ucfirst($username),
            $username,
            $username . '@example.test',
            $plainPassword === null ? null : $this->hash($plainPassword),
            false,
            false,
            Role::Employee,
            Relationship::Employment,
            $active,
            1,
        );

        return $this->users[$id] = $user;
    }

    public function findByUsername(string $username): User
    {
        foreach ($this->users as $user) {
            if ($user->username === $username) {
                return $user;
            }
        }
        throw new UserNotFoundException();
    }

    public function findByEmail(string $email): User
    {
        foreach ($this->users as $user) {
            if ($user->email === $email) {
                return $user;
            }
        }
        throw new UserNotFoundException();
    }

    public function get(int $id): User
    {
        return $this->users[$id] ?? throw new UserNotFoundException();
    }

    public function replacePassword(int $userId, string $passwordHash): int
    {
        $user = $this->get($userId);
        $this->users[$userId] = new User(
            $user->id,
            $user->name,
            $user->username,
            $user->email,
            $passwordHash,
            false,
            $user->tracksTime,
            $user->role,
            $user->relationship,
            $user->active,
            $user->sessionVersion + 1,
        );

        return $this->users[$userId]->sessionVersion;
    }

    public function record(string $login, string $ip, bool $succeeded, DateTimeImmutable $at): void
    {
        $this->attempts[] = ['login' => $login, 'ip' => $ip, 'succeeded' => $succeeded, 'at' => $at];
    }

    public function failuresForLogin(string $login, DateTimeImmutable $since): int
    {
        return $this->countFailures(static fn (array $a): bool => $a['login'] === $login, $since);
    }

    public function failuresForIp(string $ip, DateTimeImmutable $since): int
    {
        return $this->countFailures(static fn (array $a): bool => $a['ip'] === $ip, $since);
    }

    public function forgetFailures(string $login): void
    {
        $this->attempts = array_values(array_filter(
            $this->attempts,
            static fn (array $a): bool => $a['login'] !== $login || $a['succeeded'],
        ));
    }

    public function hash(string $plain): string
    {
        return 'hashed:' . $plain;
    }

    public function verify(string $plain, string $hash): bool
    {
        return $hash === 'hashed:' . $plain;
    }

    /** @param callable(array{login: string, ip: string, succeeded: bool, at: DateTimeImmutable}): bool $matches */
    private function countFailures(callable $matches, DateTimeImmutable $since): int
    {
        return count(array_filter(
            $this->attempts,
            static fn (array $a): bool => !$a['succeeded'] && $a['at'] >= $since && $matches($a),
        ));
    }
}
