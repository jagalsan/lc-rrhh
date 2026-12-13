<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use LaCochera\Identity\Domain\Exception\UserNotFoundException;

interface UserRepository
{
    /** @throws UserNotFoundException */
    public function findByUsername(string $username): User;

    /** @throws UserNotFoundException */
    public function findByEmail(string $email): User;

    /** @throws UserNotFoundException */
    public function get(int $id): User;
}
