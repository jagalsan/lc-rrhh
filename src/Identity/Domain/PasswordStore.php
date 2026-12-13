<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

interface PasswordStore
{
    /**
     * Replaces the password and invalidates every other session of the user.
     *
     * @return int the new session version
     */
    public function replacePassword(int $userId, string $passwordHash): int;
}
