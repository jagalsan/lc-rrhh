<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use DateInterval;
use LaCochera\Identity\Domain\AccessLinkNotifier;
use LaCochera\Identity\Domain\AuthTokenPolicy;
use LaCochera\Identity\Domain\AuthTokens;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\LoginAttemptLog;
use LaCochera\Identity\Domain\LoginThrottlePolicy;
use LaCochera\Identity\Domain\TokenGenerator;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;

/** Always returns normally so the caller can answer identically whether or not the account exists. */
final class RequestPasswordReset
{
    private const THROTTLE_PREFIX = 'reset:';

    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthTokens $tokens,
        private readonly TokenGenerator $generator,
        private readonly AccessLinkNotifier $notifier,
        private readonly LoginAttemptLog $attempts,
        private readonly Clock $clock,
    ) {
    }

    public function execute(string $usernameOrEmail, string $ip): void
    {
        $key = self::THROTTLE_PREFIX . mb_strtolower(trim($usernameOrEmail));
        $now = $this->clock->now();
        $since = $now->sub(new DateInterval('PT' . LoginThrottlePolicy::WINDOW_MINUTES . 'M'));
        if ($this->attempts->failuresForLogin($key, $since) >= AuthTokenPolicy::RESET_REQUESTS_PER_WINDOW) {
            return;
        }
        $this->attempts->record($key, $ip, false, $now);

        $person = $this->find(mb_strtolower(trim($usernameOrEmail)));
        if ($person === null || !$person->active) {
            return;
        }
        $plain = $this->generator->generate();
        $expiresAt = AuthTokenPolicy::expiresAt(AuthTokenType::Reset, $now);
        $this->tokens->issue($person->id, AuthTokenType::Reset, AuthTokenPolicy::hash($plain), $expiresAt, null, $now);
        $this->notifier->send($person, AuthTokenType::Reset, $plain, $expiresAt);
    }

    private function find(string $login): ?User
    {
        try {
            return $this->users->findByUsername($login);
        } catch (UserNotFoundException) {
        }
        try {
            return $this->users->findByEmail($login);
        } catch (UserNotFoundException) {
            return null;
        }
    }
}
