<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use LaCochera\Identity\Domain\AuthTokenPolicy;
use LaCochera\Identity\Domain\TokenGenerator;

final class RandomTokenGenerator implements TokenGenerator
{
    public function generate(): string
    {
        return bin2hex(random_bytes(AuthTokenPolicy::TOKEN_BYTES));
    }
}
