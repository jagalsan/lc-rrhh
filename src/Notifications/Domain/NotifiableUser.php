<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

/** Minimal user data the checker needs: who to notify and where to write. */
final class NotifiableUser
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
    ) {
    }
}
