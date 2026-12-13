<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

final class LoginThrottlePolicy
{
    public const WINDOW_MINUTES = 15;
    public const MAX_FAILURES_PER_LOGIN = 5;
    public const MAX_FAILURES_PER_IP = 20;

    public static function blocks(int $failuresForLogin, int $failuresForIp): bool
    {
        return $failuresForLogin >= self::MAX_FAILURES_PER_LOGIN || $failuresForIp >= self::MAX_FAILURES_PER_IP;
    }
}
