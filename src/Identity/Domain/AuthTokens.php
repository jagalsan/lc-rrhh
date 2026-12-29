<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Exception\InvalidTokenException;

interface AuthTokens
{
    /** Stores a new token and revokes any unused token of the same type for that person. */
    public function issue(int $userId, AuthTokenType $type, string $tokenHash, DateTimeImmutable $expiresAt, ?int $createdBy, DateTimeImmutable $now): void;

    /** @throws InvalidTokenException */
    public function assertUsable(string $tokenHash, AuthTokenType $type, DateTimeImmutable $now): void;

    /**
     * Marks the token as used, once only.
     *
     * @return int the id of the person the token belongs to
     *
     * @throws InvalidTokenException
     */
    public function consume(string $tokenHash, AuthTokenType $type, DateTimeImmutable $now): int;
}
