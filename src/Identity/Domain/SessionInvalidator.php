<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

interface SessionInvalidator
{
    public function invalidateSessions(int $userId): void;
}
