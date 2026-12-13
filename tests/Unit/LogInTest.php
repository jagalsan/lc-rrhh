<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use LaCochera\Identity\Application\LogIn;
use LaCochera\Identity\Domain\Exception\InvalidCredentialsException;
use LaCochera\Identity\Domain\Exception\TooManyLoginAttemptsException;
use LaCochera\Identity\Domain\LoginThrottlePolicy;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryIdentity;
use PHPUnit\Framework\TestCase;

final class LogInTest extends TestCase
{
    private InMemoryIdentity $identity;
    private FixedClock $clock;
    private LogIn $logIn;

    protected function setUp(): void
    {
        $this->identity = new InMemoryIdentity();
        $this->clock = new FixedClock(new DateTimeImmutable('2027-02-01 09:00:00'));
        $this->logIn = new LogIn($this->identity, $this->identity, $this->identity, $this->clock);
    }

    public function testValidCredentialsReturnTheUser(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');

        $user = $this->logIn->execute('  LC.Chenoa ', 'correct-horse-battery', '10.0.0.1');

        self::assertSame('lc.chenoa', $user->username);
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');

        $this->expectException(InvalidCredentialsException::class);
        $this->logIn->execute('lc.chenoa', 'nope', '10.0.0.1');
    }

    public function testUnknownUserGetsTheSameErrorAsAWrongPassword(): void
    {
        $this->expectException(InvalidCredentialsException::class);
        $this->logIn->execute('lc.ghost', 'whatever-password', '10.0.0.1');
    }

    public function testUserWithoutPasswordCannotLogIn(): void
    {
        $this->identity->add('lc.bruno', null);

        $this->expectException(InvalidCredentialsException::class);
        $this->logIn->execute('lc.bruno', '', '10.0.0.1');
    }

    public function testInactiveUserCannotLogIn(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery', false);

        $this->expectException(InvalidCredentialsException::class);
        $this->logIn->execute('lc.chenoa', 'correct-horse-battery', '10.0.0.1');
    }

    public function testLoginIsBlockedAfterTooManyFailures(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');
        $this->failRepeatedly('lc.chenoa', LoginThrottlePolicy::MAX_FAILURES_PER_LOGIN);

        $this->expectException(TooManyLoginAttemptsException::class);
        $this->logIn->execute('lc.chenoa', 'correct-horse-battery', '10.0.0.1');
    }

    public function testBlockExpiresAfterTheWindow(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');
        $this->failRepeatedly('lc.chenoa', LoginThrottlePolicy::MAX_FAILURES_PER_LOGIN);
        $this->clock->advanceMinutes(LoginThrottlePolicy::WINDOW_MINUTES + 1);

        $user = $this->logIn->execute('lc.chenoa', 'correct-horse-battery', '10.0.0.1');

        self::assertSame('lc.chenoa', $user->username);
    }

    public function testManyFailuresFromOneIpBlockEveryAccount(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');
        for ($i = 0; $i < LoginThrottlePolicy::MAX_FAILURES_PER_IP; $i++) {
            $this->identity->record("probe{$i}", '10.0.0.9', false, $this->clock->now());
        }

        $this->expectException(TooManyLoginAttemptsException::class);
        $this->logIn->execute('lc.chenoa', 'correct-horse-battery', '10.0.0.9');
    }

    public function testSuccessfulLoginClearsPreviousFailures(): void
    {
        $this->identity->add('lc.chenoa', 'correct-horse-battery');
        $this->failRepeatedly('lc.chenoa', LoginThrottlePolicy::MAX_FAILURES_PER_LOGIN - 1);
        $this->logIn->execute('lc.chenoa', 'correct-horse-battery', '10.0.0.1');

        self::assertSame(0, $this->identity->failuresForLogin('lc.chenoa', $this->clock->now()->modify('-1 hour')));
    }

    private function failRepeatedly(string $username, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            try {
                $this->logIn->execute($username, 'wrong', '10.0.0.1');
            } catch (InvalidCredentialsException) {
            }
        }
    }
}
