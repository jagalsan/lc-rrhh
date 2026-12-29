<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

interface UserAdministration
{
    /** @return list<User> */
    public function all(): array;

    public function usernameOrEmailTaken(string $username, string $email, int $exceptUserId): bool;

    public function create(string $username, UserProfile $profile): int;

    public function updateProfile(int $userId, UserProfile $profile): void;
}
