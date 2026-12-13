<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use LaCochera\Identity\Domain\PasswordHasher;

final class NativePasswordHasher implements PasswordHasher
{
    public function hash(string $plain): string
    {
        return password_hash($plain, $this->algorithm());
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    private function algorithm(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }
}
