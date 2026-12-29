<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\AccessLinkNotifier;
use LaCochera\Identity\Domain\AuthTokenPolicy;
use LaCochera\Identity\Domain\AuthTokens;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\Exception\InvalidUserDataException;
use LaCochera\Identity\Domain\SessionInvalidator;
use LaCochera\Identity\Domain\TokenGenerator;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;

/** Admin-initiated links: first access (SendFirstAccessLink) and forced password reset (ResetPasswordForUser). */
final class SendAccessLink
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthTokens $tokens,
        private readonly TokenGenerator $generator,
        private readonly AccessLinkNotifier $notifier,
        private readonly SessionInvalidator $sessions,
        private readonly Clock $clock,
    ) {
    }

    public function sendFirstAccessLink(User $admin, int $userId): void
    {
        $this->issue($admin, $userId, false);
    }

    public function resetPasswordForUser(User $admin, int $userId): void
    {
        $this->issue($admin, $userId, true);
    }

    private function issue(User $admin, int $userId, bool $closeSessions): void
    {
        $admin->assertAdmin();
        $person = $this->users->get($userId);
        if (!$person->active) {
            throw new InvalidUserDataException('Esta persona está de baja: actívala antes de enviarle un enlace.');
        }
        if ($closeSessions) {
            $this->sessions->invalidateSessions($userId);
        }
        $now = $this->clock->now();
        $plain = $this->generator->generate();
        $expiresAt = AuthTokenPolicy::expiresAt(AuthTokenType::Invite, $now);
        $this->tokens->issue($userId, AuthTokenType::Invite, AuthTokenPolicy::hash($plain), $expiresAt, $admin->id, $now);
        $this->notifier->send($person, AuthTokenType::Invite, $plain, $expiresAt);
    }
}
