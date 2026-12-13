<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use DateTimeImmutable;
use LaCochera\Identity\Domain\LoginAttemptLog;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoLoginAttemptLog implements LoginAttemptLog
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function record(string $login, string $ip, bool $succeeded, DateTimeImmutable $at): void
    {
        $this->pdo
            ->prepare('INSERT INTO login_attempts (login, ip, succeeded, attempted_at) VALUES (?, ?, ?, ?)')
            ->execute([$login, $ip, (int) $succeeded, DatabaseTime::toDatabase($at)]);
    }

    public function failuresForLogin(string $login, DateTimeImmutable $since): int
    {
        return $this->countFailures('login', $login, $since);
    }

    public function failuresForIp(string $ip, DateTimeImmutable $since): int
    {
        return $this->countFailures('ip', $ip, $since);
    }

    public function forgetFailures(string $login): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE login = ? AND succeeded = 0')->execute([$login]);
    }

    private function countFailures(string $column, string $value, DateTimeImmutable $since): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts WHERE {$column} = ? AND succeeded = 0 AND attempted_at >= ?"
        );
        $statement->execute([$value, DatabaseTime::toDatabase($since)]);

        return (int) $statement->fetchColumn();
    }
}
