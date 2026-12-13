<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Identity\Domain\UserProfile;
use LaCochera\Identity\Domain\UserRepository;

final class InMemoryUserDirectory implements UserRepository, UserAdministration
{
    /** @var array<int, User> */
    public array $users = [];

    public function add(int $id, string $name, Role $role = Role::Employee, bool $tracksTime = true, bool $active = true): User
    {
        return $this->users[$id] = new User($id, $name, 'lc.' . strtolower($name), strtolower($name) . '@example.test', 'h', false, $tracksTime, $role, Relationship::Employment, $active, 1);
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

    public function all(): array
    {
        return array_values($this->users);
    }

    public function usernameOrEmailTaken(string $username, string $email, int $exceptUserId): bool
    {
        foreach ($this->users as $user) {
            if ($user->id !== $exceptUserId && ($user->username === $username || $user->email === $email)) {
                return true;
            }
        }

        return false;
    }

    public function create(string $username, UserProfile $profile): int
    {
        $id = count($this->users) + 1;
        $this->users[$id] = new User($id, $profile->name, $username, $profile->email, null, false, $profile->tracksTime, $profile->role, $profile->relationship, $profile->active, 1, $profile->startDate, $profile->endDate, $profile->weeklyHours, $profile->workdays, $profile->vacationDaysPerYear);

        return $id;
    }

    public function updateProfile(int $userId, UserProfile $profile): void
    {
        $old = $this->get($userId);
        $this->users[$userId] = new User($userId, $profile->name, $old->username, $profile->email, $old->passwordHash, false, $profile->tracksTime, $profile->role, $profile->relationship, $profile->active, $old->sessionVersion, $profile->startDate, $profile->endDate, $profile->weeklyHours, $profile->workdays, $profile->vacationDaysPerYear);
    }
}
