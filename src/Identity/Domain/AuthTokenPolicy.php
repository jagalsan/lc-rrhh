<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;

final class AuthTokenPolicy
{
    public const TOKEN_BYTES = 32;
    public const INVITE_VALID_DAYS = 7;
    public const RESET_VALID_MINUTES = 60;
    public const RESET_REQUESTS_PER_WINDOW = 3;

    public static function expiresAt(AuthTokenType $type, DateTimeImmutable $now): DateTimeImmutable
    {
        return match ($type) {
            AuthTokenType::Invite => $now->modify('+' . self::INVITE_VALID_DAYS . ' days'),
            AuthTokenType::Reset => $now->modify('+' . self::RESET_VALID_MINUTES . ' minutes'),
        };
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
