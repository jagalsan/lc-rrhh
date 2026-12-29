<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

use DateTimeImmutable;

final class Notification
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $type,
        public readonly string $body,
        public readonly ?string $url,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $readAt,
        public readonly ?string $dedupeKey = null,
    ) {
    }

    public function isUnread(): bool
    {
        return $this->readAt === null;
    }
}
