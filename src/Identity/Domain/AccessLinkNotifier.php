<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;

interface AccessLinkNotifier
{
    public function send(User $person, AuthTokenType $type, string $plainToken, DateTimeImmutable $expiresAt): void;
}
