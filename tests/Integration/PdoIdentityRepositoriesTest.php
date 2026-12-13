<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Infrastructure\PdoLoginAttemptLog;
use LaCochera\Identity\Infrastructure\PdoUserRepository;
use LaCochera\Tests\Support\DatabaseTestCase;

final class PdoIdentityRepositoriesTest extends DatabaseTestCase
{
    private function insertUser(string $username): int
    {
        $this->pdo->prepare(
            "INSERT INTO users (name, username, email, password_hash, created_at) VALUES ('T', ?, ?, 'h', '2027-01-01 00:00:00')"
        )->execute([$username, $username . '@example.test']);

        return (int) $this->pdo->lastInsertId();
    }

    public function testFindsUsersAndReportsMissingOnes(): void
    {
        $id = $this->insertUser('lc.test');
        $repository = new PdoUserRepository($this->pdo);

        self::assertSame($id, $repository->findByUsername('lc.test')->id);
        $this->expectException(UserNotFoundException::class);
        $repository->findByUsername('lc.nobody');
    }

    public function testReplacingThePasswordBumpsTheSessionVersionAndClearsTheForcedChange(): void
    {
        $id = $this->insertUser('lc.test');
        $this->pdo->exec('UPDATE users SET must_change_password = 1');
        $repository = new PdoUserRepository($this->pdo);

        $version = $repository->replacePassword($id, 'new-hash');

        $user = $repository->get($id);
        self::assertSame(2, $version);
        self::assertSame('new-hash', $user->passwordHash);
        self::assertFalse($user->mustChangePassword);
    }

    public function testCountsOnlyRecentFailuresAndForgetsThem(): void
    {
        $log = new PdoLoginAttemptLog($this->pdo);
        $now = new DateTimeImmutable('2027-02-01 10:00:00');
        $log->record('lc.test', '1.1.1.1', false, $now->modify('-30 minutes'));
        $log->record('lc.test', '1.1.1.1', false, $now->modify('-5 minutes'));
        $log->record('lc.test', '1.1.1.1', true, $now->modify('-4 minutes'));
        $since = $now->modify('-15 minutes');

        self::assertSame(1, $log->failuresForLogin('lc.test', $since));
        self::assertSame(1, $log->failuresForIp('1.1.1.1', $since));

        $log->forgetFailures('lc.test');
        self::assertSame(0, $log->failuresForLogin('lc.test', $since->modify('-1 day')));
    }
}
