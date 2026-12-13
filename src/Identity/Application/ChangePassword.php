<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\Exception\PasswordConfirmationException;
use LaCochera\Identity\Domain\Exception\PasswordMismatchException;
use LaCochera\Identity\Domain\Exception\WeakPasswordException;
use LaCochera\Identity\Domain\PasswordHasher;
use LaCochera\Identity\Domain\PasswordPolicy;
use LaCochera\Identity\Domain\PasswordStore;
use LaCochera\Identity\Domain\UserRepository;

final class ChangePassword
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordStore $passwords,
        private readonly PasswordHasher $hasher,
    ) {
    }

    /**
     * @return int the session version the current session must adopt to stay signed in
     *
     * @throws PasswordMismatchException
     * @throws PasswordConfirmationException
     * @throws WeakPasswordException
     */
    public function execute(int $userId, string $currentPassword, string $newPassword, string $confirmation): int
    {
        $currentHash = $this->users->get($userId)->passwordHash;
        if ($currentHash === null || !$this->hasher->verify($currentPassword, $currentHash)) {
            throw new PasswordMismatchException();
        }
        if ($newPassword !== $confirmation) {
            throw new PasswordConfirmationException();
        }
        PasswordPolicy::assertAcceptable($newPassword);

        return $this->passwords->replacePassword($userId, $this->hasher->hash($newPassword));
    }
}
