<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\AuthTokenPolicy;
use LaCochera\Identity\Domain\AuthTokens;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\Exception\InvalidTokenException;
use LaCochera\Identity\Domain\Exception\PasswordConfirmationException;
use LaCochera\Identity\Domain\Exception\WeakPasswordException;
use LaCochera\Identity\Domain\PasswordHasher;
use LaCochera\Identity\Domain\PasswordPolicy;
use LaCochera\Identity\Domain\PasswordStore;
use LaCochera\Shared\Domain\Clock;

final class SetPasswordFromToken
{
    public function __construct(
        private readonly AuthTokens $tokens,
        private readonly PasswordStore $passwords,
        private readonly PasswordHasher $hasher,
        private readonly Clock $clock,
    ) {
    }

    /** @throws InvalidTokenException */
    public function assertUsable(string $plainToken, AuthTokenType $type): void
    {
        $this->tokens->assertUsable(AuthTokenPolicy::hash($plainToken), $type, $this->clock->now());
    }

    /**
     * @throws InvalidTokenException
     * @throws PasswordConfirmationException
     * @throws WeakPasswordException
     */
    public function execute(string $plainToken, AuthTokenType $type, string $newPassword, string $confirmation): void
    {
        $hash = AuthTokenPolicy::hash($plainToken);
        $this->tokens->assertUsable($hash, $type, $this->clock->now());
        if ($newPassword !== $confirmation) {
            throw new PasswordConfirmationException();
        }
        PasswordPolicy::assertAcceptable($newPassword);

        $userId = $this->tokens->consume($hash, $type, $this->clock->now());
        $this->passwords->replacePassword($userId, $this->hasher->hash($newPassword));
    }
}
