<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;

interface LoginAttemptLog
{
    public function record(string $login, string $ip, bool $succeeded, DateTimeImmutable $at): void;

    public function failuresForLogin(string $login, DateTimeImmutable $since): int;

    public function failuresForIp(string $ip, DateTimeImmutable $since): int;

    public function forgetFailures(string $login): void;
}
