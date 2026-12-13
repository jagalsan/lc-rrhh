<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Infrastructure\InitialUsersSeeder;
use LaCochera\Identity\Infrastructure\NativePasswordHasher;
use LaCochera\Identity\Infrastructure\PdoUserRepository;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Tests\Support\DatabaseTestCase;
use LaCochera\Tests\Support\FixedClock;
use RuntimeException;

final class InitialUsersTest extends DatabaseTestCase
{
    private function seeder(Config $config): InitialUsersSeeder
    {
        return new InitialUsersSeeder($this->pdo, new NativePasswordHasher(), new FixedClock(new DateTimeImmutable('2027-01-01')), $config);
    }

    public function testCreatesTheFourInitialUsers(): void
    {
        $this->seeder($this->config)->seed();
        $users = new PdoUserRepository($this->pdo);

        $alberto = $users->findByUsername('lc.alberto');
        self::assertSame(Role::Admin, $alberto->role);
        self::assertTrue($alberto->mustChangePassword);
        self::assertFalse($alberto->tracksTime);
        self::assertTrue((new NativePasswordHasher())->verify('integration-test-password', (string) $alberto->passwordHash));

        foreach (['lc.bruno', 'lc.elena'] as $username) {
            $partner = $users->findByUsername($username);
            self::assertNull($partner->passwordHash);
            self::assertFalse($partner->canLogIn());
        }
        $chenoa = $users->findByUsername('lc.chenoa');
        self::assertTrue($chenoa->tracksTime);
        self::assertSame(Role::Employee, $chenoa->role);
    }

    public function testSeedingTwiceDoesNotDuplicateOrResetUsers(): void
    {
        $this->seeder($this->config)->seed();
        $this->pdo->exec("UPDATE users SET must_change_password = 0 WHERE username = 'lc.alberto'");
        $this->seeder($this->config)->seed();

        self::assertSame(4, $this->rowCount('users'));
        self::assertFalse((new PdoUserRepository($this->pdo))->findByUsername('lc.alberto')->mustChangePassword);
    }

    public function testFailsClearlyWhenTheInitialPasswordIsMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_INITIAL_PASSWORD');
        $this->seeder(new Config(['DB_NAME' => 'x']))->seed();
    }

    public function testMigrationsAreIdempotentAndSeedLoadsHolidaysAndAbsenceTypes(): void
    {
        $this->migrate();
        $this->migrate();

        self::assertSame(14, $this->rowCount('holidays'));
        self::assertSame(12, $this->rowCount('absence_types'));
    }
}
