<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;

final class ListUsers
{
    public function __construct(private readonly UserAdministration $users)
    {
    }

    /** @return list<User> */
    public function all(User $admin): array
    {
        $admin->assertAdmin();

        return $this->users->all();
    }

    /** @return list<User> active people, for filters and name lookups */
    public function team(): array
    {
        return array_values(array_filter($this->users->all(), static fn (User $u): bool => $u->active));
    }
}
