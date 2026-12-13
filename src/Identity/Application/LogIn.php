<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use DateInterval;
use DateTimeImmutable;
use LaCochera\Identity\Domain\Exception\InvalidCredentialsException;
use LaCochera\Identity\Domain\Exception\TooManyLoginAttemptsException;
use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\LoginAttemptLog;
use LaCochera\Identity\Domain\LoginThrottlePolicy;
use LaCochera\Identity\Domain\PasswordHasher;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;

final class LogIn
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly LoginAttemptLog $attempts,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @throws TooManyLoginAttemptsException
     * @throws InvalidCredentialsException
     */
    public function execute(string $username, string $password, string $ip): User
    {
        $login = mb_strtolower(trim($username));
        $now = $this->clock->now();
        $this->assertNotThrottled($login, $ip, $now->sub(new DateInterval('PT' . LoginThrottlePolicy::WINDOW_MINUTES . 'M')));

        $user = $this->authenticate($login, $password);
        $this->attempts->record($login, $ip, $user !== null, $now);
        if ($user === null) {
            throw new InvalidCredentialsException();
        }
        $this->attempts->forgetFailures($login);

        return $user;
    }

    private function assertNotThrottled(string $login, string $ip, DateTimeImmutable $since): void
    {
        $blocked = LoginThrottlePolicy::blocks(
            $this->attempts->failuresForLogin($login, $since),
            $this->attempts->failuresForIp($ip, $since),
        );
        if ($blocked) {
            throw new TooManyLoginAttemptsException();
        }
    }

    private function authenticate(string $login, string $password): ?User
    {
        try {
            $user = $this->users->findByUsername($login);
        } catch (UserNotFoundException) {
            $this->hasher->verify($password, $this->hasher->hash($password));

            return null;
        }
        $hash = $user->passwordHash;
        if ($hash === null || !$this->hasher->verify($password, $hash)) {
            return null;
        }

        return $user->canLogIn() ? $user : null;
    }
}
