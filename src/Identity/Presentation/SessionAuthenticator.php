<?php

declare(strict_types=1);

namespace LaCochera\Identity\Presentation;

use LaCochera\Identity\Domain\Exception\UserNotFoundException;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Presentation\Http\Session;

final class SessionAuthenticator
{
    private const USER_KEY = 'user_id';
    private const VERSION_KEY = 'session_version';

    public function __construct(private readonly Session $session, private readonly UserRepository $users)
    {
    }

    public function signIn(User $user): void
    {
        $this->session->regenerate();
        $this->session->set(self::USER_KEY, $user->id);
        $this->session->set(self::VERSION_KEY, $user->sessionVersion);
    }

    public function adoptSessionVersion(int $version): void
    {
        $this->session->set(self::VERSION_KEY, $version);
    }

    public function signOut(): void
    {
        $this->session->destroy();
    }

    public function currentUser(): ?User
    {
        $id = $this->session->get(self::USER_KEY);
        $version = $this->session->get(self::VERSION_KEY);
        if (!is_int($id) || !is_int($version)) {
            return null;
        }
        try {
            $user = $this->users->get($id);
        } catch (UserNotFoundException) {
            return null;
        }
        if (!$user->holdsSession($version)) {
            $this->signOut();

            return null;
        }

        return $user;
    }
}
