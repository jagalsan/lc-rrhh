<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $username,
        public readonly string $email,
        public readonly ?string $passwordHash,
        public readonly bool $mustChangePassword,
        public readonly bool $tracksTime,
        public readonly Role $role,
        public readonly Relationship $relationship,
        public readonly bool $active,
        public readonly int $sessionVersion,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function canLogIn(): bool
    {
        return $this->active && $this->passwordHash !== null;
    }

    public function holdsSession(int $sessionVersion): bool
    {
        return $this->active && $this->sessionVersion === $sessionVersion;
    }
}
