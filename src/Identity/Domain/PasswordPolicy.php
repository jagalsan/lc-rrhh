<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use LaCochera\Identity\Domain\Exception\WeakPasswordException;

final class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    /** @throws WeakPasswordException */
    public static function assertAcceptable(string $password): void
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            throw WeakPasswordException::tooShort(self::MIN_LENGTH);
        }
    }
}
